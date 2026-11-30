<?php

namespace Tests\Unit\Services;

use App\Models\Machine;
use App\Models\MachineImage;
use App\Services\MachineImageService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MachineImageServiceTest extends TestCase
{
    use RefreshDatabase;

    private MachineImageService $service;
    private Machine $machine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(MachineImageService::class);
        $this->machine = Machine::factory()->create();
    }

    private function decoded(MachineImage $image): \GdImage
    {
        return imagecreatefromstring(base64_decode(MachineImage::find($image->id)->data));
    }

    public function test_large_photo_is_reduced_to_webp_keeping_ratio()
    {
        $image = $this->service->store($this->machine, UploadedFile::fake()->image('a.jpg', 1200, 2400));

        $this->assertSame(['image/webp', 480, 960], [$image->mime, $image->width, $image->height]);
        $this->assertSame(16, strlen($image->hash));
        $this->assertSame($image->bytes, strlen(base64_decode(MachineImage::find($image->id)->data)));
        // Es realmente WebP: cabecera RIFF....WEBP
        $this->assertStringStartsWith('RIFF', base64_decode(MachineImage::find($image->id)->data));
    }

    public function test_small_photo_is_not_upscaled()
    {
        $image = $this->service->store($this->machine, UploadedFile::fake()->image('a.png', 300, 200));

        $this->assertSame([300, 200], [$image->width, $image->height]);
    }

    public function test_transparent_png_gets_white_background()
    {
        $im = imagecreatetruecolor(50, 50);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
        $path = tempnam(sys_get_temp_dir(), 'png');
        imagepng($im, $path);

        $image = $this->service->store($this->machine, new UploadedFile($path, 't.png', 'image/png', null, true));
        $rgb = imagecolorat($this->decoded($image), 25, 25);

        // Blanco (con margen por la compresión con pérdida)
        $this->assertGreaterThan(240, ($rgb >> 16) & 0xFF);
        $this->assertGreaterThan(240, $rgb & 0xFF);
    }

    public function test_replacing_the_photo_keeps_one_row_and_changes_hash()
    {
        $first = $this->service->store($this->machine, UploadedFile::fake()->image('a.jpg', 400, 300));
        $second = $this->service->store($this->machine, UploadedFile::fake()->image('b.png', 640, 480));

        $this->assertSame(1, MachineImage::count());
        $this->assertNotSame($first->hash, $second->hash);
    }

    public function test_delete_removes_the_photo()
    {
        $this->service->store($this->machine, UploadedFile::fake()->image('a.jpg', 100, 100));
        $this->service->delete($this->machine);

        $this->assertSame(0, MachineImage::count());
    }

    public function test_rejects_files_that_are_not_images()
    {
        $path = tempnam(sys_get_temp_dir(), 'fake');
        file_put_contents($path, '<?php echo "hola"; ?>');

        $this->assertThrows(
            fn () => $this->service->store($this->machine, new UploadedFile($path, 'foto.jpg', 'image/jpeg', null, true)),
            Exception::class,
            'no es una imagen'
        );
    }

    public function test_rejects_unsupported_formats()
    {
        $path = tempnam(sys_get_temp_dir(), 'gif');
        imagegif(imagecreatetruecolor(10, 10), $path);

        $this->assertThrows(
            fn () => $this->service->store($this->machine, new UploadedFile($path, 'a.gif', 'image/gif', null, true)),
            Exception::class
        );
    }

    public function test_rejects_huge_resolution_before_decoding()
    {
        // PNG con cabecera que declara 10.000 × 10.000 px (100 MP) sin datos reales:
        // debe rechazarse leyendo solo la cabecera, sin reservar memoria para decodificarla.
        $ihdr = pack('NNCCCCC', 10000, 10000, 8, 2, 0, 0, 0);
        $chunk = fn ($type, $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $png = "\x89PNG\r\n\x1a\n" . $chunk('IHDR', $ihdr) . $chunk('IEND', '');
        $path = tempnam(sys_get_temp_dir(), 'big');
        file_put_contents($path, $png);

        $this->assertThrows(
            fn () => $this->service->store($this->machine, new UploadedFile($path, 'big.png', 'image/png', null, true)),
            Exception::class,
            'resolución demasiado alta'
        );
    }

    public function test_jpeg_exif_orientation_is_applied()
    {
        if (!function_exists('exif_read_data')) {
            $this->markTestSkipped('Extensión exif no disponible');
        }

        // JPEG 200×100 con EXIF Orientation = 6 (rotar 90°): debe quedar vertical 100×200
        $im = imagecreatetruecolor(200, 100);
        ob_start();
        imagejpeg($im);
        $jpeg = ob_get_clean();

        $tiff = "MM\x00\x2A\x00\x00\x00\x08" . "\x00\x01" . "\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00" . "\x00\x00\x00\x00";
        $app1 = "Exif\x00\x00" . $tiff;
        $segment = "\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1;
        $path = tempnam(sys_get_temp_dir(), 'exif');
        file_put_contents($path, substr($jpeg, 0, 2) . $segment . substr($jpeg, 2));

        $image = $this->service->store($this->machine, new UploadedFile($path, 'cel.jpg', 'image/jpeg', null, true));

        $this->assertSame([100, 200], [$image->width, $image->height]);
    }
}
