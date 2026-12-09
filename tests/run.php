<?php

declare(strict_types=1);

// Dependency-free test runner: php tests/run.php
ini_set('error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'); // expected failures are logged on purpose
require __DIR__ . '/../src/Photo.php';
require __DIR__ . '/../src/Booth.php';
require __DIR__ . '/../src/Moderation/Verdict.php';
require __DIR__ . '/../src/Moderation/AiClient.php';
require __DIR__ . '/../src/Moderation/DemoClient.php';
require __DIR__ . '/../src/Moderation/ClaudeClient.php';
require __DIR__ . '/../src/Moderation/Moderation.php';

// The SDK is optional and not installed for tests; this stands in for its HTTP error class.
if (!class_exists(\Anthropic\Core\Exceptions\APIStatusException::class)) {
    eval('namespace Anthropic\Core\Exceptions; class APIStatusException extends \Exception {}');
}

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . PHP_EOL;
    $failures += $ok ? 0 : 1;
}

function section(string $title): void
{
    echo PHP_EOL . $title . PHP_EOL;
}

function rejects(string $dataUrl): bool
{
    try {
        Photo::fromDataUrl($dataUrl);
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

function throws(callable $fn, string $message): bool
{
    try {
        $fn();
        return false;
    } catch (DomainException $e) {
        return $e->getMessage() === $message;
    }
}

function newBooth(): Booth
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));

    return new Booth($pdo);
}

function guest(Booth $booth, string $name, bool $wall): int
{
    return $booth->registerGuest(['name' => $name, 'email' => 'teste@exemplo.com', 'state' => 'SP', 'marketing' => false, 'wall' => $wall]);
}

/** Fake of the SDK's messages resource: returns a canned message or throws. */
function fakeMessages(callable $create): object
{
    return new class($create) {
        public array $calls = [];
        public function __construct(private $create)
        {
        }
        public function create(...$args): object
        {
            $this->calls[] = $args;
            return ($this->create)();
        }
    };
}

function message(string $stopReason, ?string $text): object
{
    return (object) ['stopReason' => $stopReason, 'content' => $text === null ? [] : [(object) ['type' => 'text', 'text' => $text]]];
}

// 1x1 transparent PNG
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

section('Upload validation');
check('accepts a real PNG data URL', Photo::fromDataUrl('data:image/png;base64,' . base64_encode($png)) === $png);
check('rejects a JPEG data URL', rejects('data:image/jpeg;base64,' . base64_encode($png)));
check('rejects invalid base64', rejects('data:image/png;base64,***'));
check('rejects bytes that are not a PNG', rejects('data:image/png;base64,' . base64_encode('<?php echo 1;')));
check('rejects images over 5 MB', rejects('data:image/png;base64,' . base64_encode($png . str_repeat('0', Photo::MAX_BYTES))));

$dir = sys_get_temp_dir() . '/booth-test-' . bin2hex(random_bytes(4));
$name = Photo::store($png, $dir);
check('stores the photo under a random .png name', preg_match('/^[a-f0-9]{32}\.png$/', $name) === 1 && file_get_contents("$dir/$name") === $png);
unlink("$dir/$name");
rmdir($dir);

section('Wall moderation (Claude client)');
$ok = fakeMessages(fn () => message('end_turn', '{"approve": true, "reason": "Pessoa posando."}'));
$verdict = (new ClaudeClient('test-model', $ok))->moderate($png);
check('approve=true becomes "approved" with the model reason', $verdict->status === 'approved' && $verdict->reason === 'Pessoa posando.' && $verdict->by === 'claude');
$sent = $ok->calls[0];
check('sends the photo as a base64 PNG and nothing about the guest', $sent['messages'][0]['content'][0]['source'] === ['type' => 'base64', 'mediaType' => 'image/png', 'data' => base64_encode($png)]
    && count($sent['messages'][0]['content']) === 2);
check('asks for the {approve, reason} JSON schema, no thinking or temperature', $sent['outputConfig']['format']['schema']['required'] === ['approve', 'reason']
    && !isset($sent['thinking']) && !isset($sent['temperature']) && $sent['model'] === 'test-model');

$no = (new ClaudeClient('m', fakeMessages(fn () => message('end_turn', '{"approve": false, "reason": "Gesto obsceno."}'))))->moderate($png);
check('approve=false becomes "rejected"', $no->status === 'rejected' && $no->reason === 'Gesto obsceno.');

$refusal = (new ClaudeClient('m', fakeMessages(fn () => message('refusal', '{"approve": true, "reason": "x"}'))))->moderate($png);
check('a refusal is never an approval: pending human review', $refusal->status === 'pending');

$apiError = (new ClaudeClient('m', fakeMessages(fn () => throw new \Anthropic\Core\Exceptions\APIStatusException('529 overloaded'))))->moderate($png);
check('an API error falls back to pending human review', $apiError->status === 'pending');

$garbled = (new ClaudeClient('m', fakeMessages(fn () => message('end_turn', 'not json'))))->moderate($png);
$empty = (new ClaudeClient('m', fakeMessages(fn () => message('max_tokens', null))))->moderate($png);
check('unreadable or empty output stays pending', $garbled->status === 'pending' && $empty->status === 'pending');

$crash = new class implements AiClient {
    public function moderate(string $pngBytes): Verdict
    {
        throw new RuntimeException('network down');
    }
};
check('any other failure stays pending instead of breaking the upload', Moderation::review($crash, $png)->status === 'pending');
check('with the check off there is no verdict at all', Moderation::review(null, $png) === null);

section('Wall moderation (settings and demo client)');
check('AI is off by default', Moderation::mode([]) === 'off' && Moderation::client(['ai' => 'off']) === null);
check('claude mode without SDK or API key behaves as off', Moderation::mode(['ai' => 'claude']) === 'off');
check('demo mode uses the offline rules', Moderation::client(['ai' => 'demo']) instanceof DemoClient);

$canvas = imagecreatetruecolor(1280, 960);
for ($i = 0; $i < 4000; $i++) {
    imagesetpixel($canvas, random_int(0, 1279), random_int(0, 959), imagecolorallocate($canvas, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
}
ob_start();
imagepng($canvas);
$busy = ob_get_clean();
$blank = imagecreatetruecolor(1280, 960);
ob_start();
imagepng($blank);
$flat = ob_get_clean();

$demo = new DemoClient();
$demoOk = $demo->moderate($busy);
check('demo client approves a 4:3 image with content', $demoOk->status === 'approved' && $demoOk->by === 'demo');
check('demo client rejects a blank capture and a tiny image', $demo->moderate($flat)->status === 'rejected' && $demo->moderate($png)->status === 'rejected');
check('demo output is labeled "modo demonstração (sem IA)"', str_starts_with($demoOk->reason, 'modo demonstração (sem IA)')
    && str_starts_with($demo->moderate($flat)->reason, 'modo demonstração (sem IA)'));
check('demo client gives the same answer every time', $demo->moderate($busy) == $demo->moderate($busy));

section('Photo wall');
$booth = newBooth();
$optedIn = guest($booth, 'Ana Wall', true);
$optedOut = guest($booth, 'Beto Private', false);

$approved = $booth->addPhoto($optedIn, 'a.png', 'kiosk');
$pending = $booth->addPhoto($optedIn, 'b.png', 'kiosk');
$rejected = $booth->addPhoto($optedIn, 'c.png', 'kiosk');
$private = $booth->addPhoto($optedOut, 'd.png', 'kiosk');
check('a new photo is not on the wall before a decision', $booth->wallPhotos() === []);

$booth->applyVerdict($approved, Verdict::decided(true, 'ok', 'demo'));
$booth->applyVerdict($rejected, Verdict::decided(false, 'no', 'demo'));
$booth->applyVerdict($pending, Verdict::pending('error', 'claude'));
$booth->applyVerdict($private, Verdict::decided(true, 'ok', 'demo'));
$booth->decide($private, true);
check('wall shows only opted-in and approved photos', $booth->wallPhotos() === ['a.png']);
check('no approval can put an opted-out photo on the wall', $booth->photo($private)['wall_status'] === 'none' && !$booth->isOnWall('d.png'));
check('wall data carries file names only, no guest fields', array_filter($booth->wallPhotos(), fn ($row) => !is_string($row)) === []);

$booth->decide($pending, true);
check('staff can approve a photo left pending', $booth->wallPhotos() === ['b.png', 'a.png'] && $booth->photo($pending)['moderated_by'] === 'human');
$booth->decide($approved, false);
check('staff can take an approved photo off the wall', $booth->wallPhotos() === ['b.png'] && !$booth->isOnWall('a.png'));
$booth->decide($rejected, true);
check('staff can overrule an automated rejection', $booth->isOnWall('c.png'));
$booth->applyVerdict($approved, Verdict::decided(true, 'late answer', 'claude'));
check('a late automated verdict does not undo a staff decision', $booth->photo($approved)['wall_status'] === 'rejected');
check('queue lists opted-in photos only', count($booth->queue()) === 3 && $booth->queueCounts() === ['pending' => 0, 'approved' => 2, 'rejected' => 1]);

section('Photographer linking');
$booth = newBooth();
$juliana = guest($booth, 'Juliana Prado', true);
$julio = guest($booth, 'Julio Azevedo', false);
guest($booth, 'Marina Lopes', false);
$code = $booth->guest($juliana)['code'];
check('guest code is 2 letters + 2 digits without look-alike characters', preg_match('/^[ACDEFGHJKMNPQRTUVWXY]{2}[234679]{2}$/', $code) === 1);
check('code finds exactly that guest, ignoring case and spaces', array_column($booth->searchGuests(' ' . strtolower($code[0] . $code[1]) . ' ' . substr($code, 2)), 'id') === [$juliana]);
check('name search matches part of the name, newest first', array_column($booth->searchGuests('jul'), 'id') === [$julio, $juliana]);
check('unknown code or name finds nobody', $booth->searchGuests('ZZ99') === [] && $booth->searchGuests('') === []);
check('LIKE wildcards in the search are taken literally', $booth->searchGuests('%') === []);

$photo = $booth->addPhoto($juliana, 'p.png', 'photographer');
check('photographer photo is linked to the chosen guest', $booth->photo($photo)['guest_id'] === $juliana && $booth->photo($photo)['source'] === 'photographer' && $booth->photoCount($juliana) === 1);
check('it follows the guest wall consent', $booth->photo($photo)['wall_status'] === 'pending'
    && $booth->photo($booth->addPhoto($julio, 'q.png', 'photographer'))['wall_status'] === 'none');
$token = $booth->guest($juliana)['upload_token'];
check('photographer upload keeps the kiosk upload token valid', $booth->guestByUploadToken($token)['id'] === $juliana);
$booth->addPhoto($juliana, 'k.png', 'kiosk');
check('kiosk upload token works once', $booth->guestByUploadToken($token) === null && $booth->guestByUploadToken('nope') === null);

section('Retake limit');
$booth = newBooth();
$id = guest($booth, 'Rafa', false);
check('three retakes are allowed', [$booth->useRetake($id), $booth->useRetake($id), $booth->useRetake($id)] === [2, 1, 0]);
check('the fourth retake is refused', throws(fn () => $booth->useRetake($id), 'retake_limit'));
check('the refused retake is not counted', $booth->guest($id)['retakes'] === Booth::MAX_RETAKES && Booth::retakesLeft(7) === 0);

section('Staff PIN');
check('five wrong PINs lock that address only', (function () use ($booth) {
    for ($i = 0; $i < 5; $i++) {
        if ($booth->pinLocked('10.0.0.1')) {
            return false;
        }
        $booth->recordPinFailure('10.0.0.1');
    }
    return $booth->pinLocked('10.0.0.1') && !$booth->pinLocked('10.0.0.2');
})());

echo $failures ? "\n$failures test(s) failed\n" : "\nAll tests passed\n";
exit($failures ? 1 : 0);
