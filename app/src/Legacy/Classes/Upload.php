<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Legacy\Classes;

use Chevereto\Url\UrlValidate;
use Exception;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Drivers\Vips\Driver as VipsDriver;
use LogicException;
use PHPExif\Adapter\Exiftool as ExifToolAdapter;
use PHPExif\Enum\ReaderType as ExifReaderType;
use PHPExif\Exif;
use PHPExif\Reader\Reader as ExifReader;
use RuntimeException;
use Throwable;
use function Chevere\Message\message;
use function Chevereto\Legacy\G\absolute_to_url;
use function Chevereto\Legacy\G\add_ending_slash;
use function Chevereto\Legacy\G\ends_with;
use function Chevereto\Legacy\G\fetch_url;
use function Chevereto\Legacy\G\format_bytes;
use function Chevereto\Legacy\G\forward_slash;
use function Chevereto\Legacy\G\get_basename_without_extension;
use function Chevereto\Legacy\G\get_bytes;
use function Chevereto\Legacy\G\get_client_ip;
use function Chevereto\Legacy\G\get_file_extension;
use function Chevereto\Legacy\G\get_filename;
use function Chevereto\Legacy\G\get_image_fileinfo;
use function Chevereto\Legacy\G\get_mimetype;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\get_video_fileinfo;
use function Chevereto\Legacy\G\is_animated_webp;
use function Chevereto\Legacy\G\is_image_url;
use function Chevereto\Legacy\G\is_url;
use function Chevereto\Legacy\G\is_writable;
use function Chevereto\Legacy\G\mime_to_extension;
use function Chevereto\Legacy\G\name_unique_file;
use function Chevereto\Legacy\G\unlinkIfExists;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\imageManager;
use function Chevereto\Legacy\missing_values_to_exception;
use function Chevereto\Legacy\system_notification_email;
use function Chevereto\Vars\env;
use function Chevereto\Vars\session;
use function Chevereto\Vars\sessionVar;

class Upload
{
    public const AVAILABLE_TYPES = [
        // 0 => 'all',
        1 => 'image',       // 2^0
        2 => 'video',       // 2^1
        // 4 => 'audio',    // 2^2
        // 8 => 'document', // 2^3
        // 16 => 'other',   // 2^4
    ];

    public bool $detectFlood = true;

    public string $mediaType = 'image';

    private string $source_name;

    private string $extension;

    private array $source_image_fileinfo;

    private string $fixed_filename;

    private ?Exif $source_image_exif = null;

    private string $uploaded_file;

    private ImageConvert $ImageConvert;

    // filename => name.ext
    // file => /full/path/to/name.ext
    // name => name

    private array|string $source;

    private string $source_extension;

    private array $uploaded = [];

    private array $options = [];

    private string $destination;

    private string $type;

    private string $name;

    private ?int $storage_id;

    private string $downstream;

    private string $source_filename;

    private ?string $checksum = null;

    private UrlValidate $urlValidate;

    private bool $isFiles = true;

    public function uploaded(): array
    {
        return $this->uploaded;
    }

    public function source(): string|array
    {
        return $this->source;
    }

    public function setIsFiles(bool $isFiles): void
    {
        $this->isFiles = $isFiles;
    }

    public function setSource(array|string $source): void
    {
        $this->source = $source;
        $this->type = (is_image_url($this->source) || is_url($this->source))
            ? 'url'
            : 'file';
        $this->source_extension = pathinfo(
            $this->type === 'url'
                ? $this->source
                : $this->source['name'],
            PATHINFO_EXTENSION
        );
        $this->source_extension = strtolower($this->source_extension);
        if ($this->type === 'url') {
            if (Settings::get('enable_uploads_url') === false) {
                throw new LogicException(
                    message('URL uploading is disabled'),
                    403
                );
            }
            $this->urlValidate = new UrlValidate($this->source);
        }
    }

    public function setDestination(string $destination): void
    {
        $this->destination = forward_slash($destination);
    }

    public function setStorageId(?int $storage_id): void
    {
        $this->storage_id = $storage_id;
    }

    public function setFilename(string $name): void
    {
        $this->name = $name;
    }

    public function setChecksum(string $checksum): void
    {
        $this->checksum = $checksum;
    }

    public function setOptions(array $options): void
    {
        $this->options = $options;
    }

    public function setOption(string $key, mixed $value): void
    {
        $this->options[$key] = $value;
    }

    public static function getDefaultOptions(): array
    {
        return [
            'max_size' => get_bytes('2 MB'),
            'filenaming' => 'original',
            'exif' => true,
            'allowed_formats' => self::getAvailableImageFormats(),
        ];
    }

    public function exec(): void
    {
        $this->options = array_merge(self::getDefaultOptions(), (array) $this->options);
        $this->validateInput(); // Exception 1
        $this->fetchSource(); // Exception 2
        $this->validateSourceFile(); // Exception 3
        if (! is_array($this->options['allowed_formats'])) {
            $this->options['allowed_formats'] = explode(',', $this->options['allowed_formats']);
        }
        $this->source_name = get_basename_without_extension(
            $this->type === 'url'
                ? $this->source
                : $this->source['name']
        );
        $this->extension = $this->source_image_fileinfo['extension'];
        if ($this->extension === 'jpeg' && $this->source_extension === 'jpg') {
            $this->extension = 'jpg';
        }
        if (! isset($this->name)) {
            $this->name = $this->source_name;
        }
        $this->name = ltrim($this->name, '.');
        if (get_file_extension($this->name) === $this->extension) {
            $this->name = get_basename_without_extension($this->name);
        }
        $this->fixed_filename = preg_replace(
            '/(.*)\.(th|md|original|lg)\.([\w]+)$/',
            '$1.$3',
            $this->name . '.' . $this->extension
        );
        $is_360 = false;
        if (in_array($this->extension, ['jpg', 'jpeg'], true)) {
            $exifToolBinary = env()['CHEVERETO_BINARY_EXIFTOOL'] ?? '';
            if ($exifToolBinary !== '') {
                try {
                    $exifTool = new ExifTool($exifToolBinary);
                } catch (RuntimeException) {
                }
                // ExifTool adapter doesn't work with SONY exif
                // Mind to check in the future?
                // $adapter = new ExifToolAdapter([
                //     'toolPath' => $exifTool->binary(),
                // ]);
                // $reader = new ExifReader($adapter);
            }
            $exifTranBinary = env()['CHEVERETO_BINARY_EXIFTRAN'] ?? '';
            if ($exifTranBinary !== '') {
                try {
                    $exifTran = new ExifTran($exifTranBinary);
                } catch (RuntimeException) {
                }
            }
            $reader = ExifReader::factory(ExifReaderType::NATIVE);
            $xmpDataExtractor = new XmpMetadataExtractor();
            $xmpData = $xmpDataExtractor->extractFromFile($this->downstream);
            $is_360 = false;
            if ($xmpData['rdf:RDF']['rdf:Description'] ?? false) {
                $projectionType = $xmpData['rdf:RDF']['rdf:Description']['@attributes']['ProjectionType']
                    ?? $xmpData['rdf:RDF']['rdf:Description'][0]['GPano:ProjectionType']
                    ?? '';
                $usePanoramaViewer = $xmpData['rdf:RDF']['rdf:Description'][0]['GPano:UsePanoramaViewer']
                    ?? '';
                $is_360 = strtolower($projectionType) === 'equirectangular'
                    || strtolower($usePanoramaViewer) === 'true';
            }
            if (array_key_exists('exif', $this->options)) {
                try {
                    $this->source_image_exif = $reader->read($this->downstream);
                } catch (Throwable) {
                }
                if ($this->source_image_exif instanceof Exif) {
                    $this->source_image_exif->setFileName($this->source_filename);
                    $orientation = $this->source_image_exif->getOrientation();
                    // Note: Zero string means false in this context
                    if ($orientation === '0') {
                        $orientation = false;
                    }
                    if ($orientation !== false) {
                        if (isset($exifTran)) {
                            $exifTran->orientate($this->downstream);
                        } else {
                            imageManager()
                                ->decodePath($this->downstream)
                                ->orient()
                                ->save(quality: 90);
                        }
                    }
                }
                if (! $this->options['exif']) {
                    $this->source_image_exif = null;
                    if (isset($exifTool)) {
                        $exifTool->strip($this->downstream);
                    } else {
                        if (imageManager()->driver instanceof ImagickDriver) {
                            $img = imageManager()->decodePath($this->downstream);
                            $img->core()->native()->stripImage();
                            $img->save(quality: 90);
                        } elseif (imageManager()->driver instanceof VipsDriver) {
                            imageManager()
                                ->decodePath($this->downstream)
                                ->save(quality: 90, strip: true);
                        } else {
                            $img = @imagecreatefromjpeg($this->downstream);
                            if ($img) {
                                imagejpeg($img, $this->downstream, 90);
                                imagedestroy($img);
                            } else {
                                throw new Exception('Unable to create a new JPEG without Exif data', 644);
                            }
                        }
                    }
                }
            }
            // Orientation fix and Exif strip rewrite the file (dimensions, size)
            $this->source_image_fileinfo = get_image_fileinfo(
                $this->downstream,
                $this->source_image_fileinfo['checksum']
            );
        }
        /*
         * Set uploaded_file
         * Local storage uploads will be allocated at the target destination
         * External storage will be allocated to the temp directory
         */
        if (isset($this->storage_id)) {
            $this->uploaded_file = forward_slash(dirname($this->downstream))
                . '/'
                . StorageService::getStorageValidFilename($this->fixed_filename, $this->storage_id, $this->options['filenaming'], $this->destination);
        } else {
            $this->uploaded_file = name_unique_file($this->destination, $this->fixed_filename, $this->options['filenaming']);
        }
        $this->panicExtension($this->uploaded_file);
        $this->source = [
            'filename' => $this->source_filename, // file.ext
            'name' => $this->source_name, // file
            'image_exif' => $this->source_image_exif,
            'type' => $this->mediaType,
            'fileinfo' => $this->source_image_fileinfo,
        ];
        if (stream_resolve_include_path($this->downstream) === false) {
            throw new Exception('Concurrency: Downstream gone, aborting operation', 666);
        }
        if (stream_resolve_include_path($this->uploaded_file) !== false) {
            throw new Exception('Concurrency: Target uploaded file already exists, aborting operation', 666);
        }

        try {
            $uploaded = rename($this->downstream, $this->uploaded_file); // slow: 6s
        } catch (Throwable) {
            $uploaded = file_exists($this->uploaded_file);
        }
        unlinkIfExists($this->downstream);
        if (! $uploaded) {
            unlinkIfExists($this->uploaded_file);

            throw new Exception("Can't move temp file to its destination", 600);
        }
        if (! isset($this->storage_id)) {
            try {
                chmod($this->uploaded_file, 0644);
            } catch (Throwable) {
            }
        }
        $fileInfo = $this->source_image_fileinfo;
        $fileInfo['filename'] = basename($this->uploaded_file);
        $fileInfo['name'] = get_basename_without_extension($this->uploaded_file);
        $fileInfo['url'] = absolute_to_url($this->uploaded_file);
        $fileInfo['is_360'] = $is_360;
        $frameFile = null;
        if ($this->mediaType === 'video') {
            $frameFile = ImageService::getVideoFrame(
                $this->uploaded_file,
                (int) ($fileInfo['duration'] / 4)
            );
        }
        $this->uploaded = [
            'file' => $this->uploaded_file,
            'filename' => get_filename($this->uploaded_file),
            'name' => get_basename_without_extension($this->uploaded_file),
            'type' => $this->mediaType,
            'fileinfo' => $fileInfo,
            'frame' => $frameFile,
            'frameinfo' => $frameFile ? get_image_fileinfo($frameFile) : [],
            'extension' => $this->extension,
        ];
    }

    public static function getAvailableImageFormats(): array
    {
        return explode(',', Settings::UPLOAD_AVAILABLE_IMAGE_FORMATS);
    }

    public static function getTempNam(string $failoverDir = '', string $suffix = ''): string
    {
        if ($failoverDir === '') {
            $failoverDir = sys_get_temp_dir();
        }
        $chvIdPrefix = 'chv'
            . env()['CHEVERETO_TENANT']
            . '_upload_'
            . $suffix;
        $tempNam = @tempnam(sys_get_temp_dir(), $chvIdPrefix);
        if (! $tempNam || ! @is_writable($tempNam)) {
            $tempNam = @tempnam($failoverDir, $chvIdPrefix);
            if (! $tempNam) {
                throw new Exception("Can't get a tempnam", 600);
            }
        }

        return $tempNam;
    }

    /**
     * validate_input aka "first stage validation"
     * This checks for valid input source data.
     *
     * @Exception 1XX
     */
    protected function validateInput(): void
    {
        $check_missing = ['type', 'source', 'destination'];
        missing_values_to_exception($this, Exception::class, $check_missing, 600);
        if (! preg_match('/^(url|file)$/', $this->type)) {
            throw new Exception('Invalid upload type', 610);
        }
        if ($this->detectFlood) {
            $flood = self::handleFlood();
            if ($flood !== []) {
                throw new Exception(
                    _s(
                        'Flooding detected. You can only upload %limit% %content% per %time%',
                        [
                            '%content%' => _n('image', 'images', $flood['limit']),
                            '%limit%' => $flood['limit'],
                            '%time%' => $flood['by'],
                        ]
                    ),
                    130
                );
            }
        }
        if ($this->type === 'file') {
            if (count($this->source) < 5) { // Valid $_FILES ?
                throw new Exception('Invalid file source', 620);
            }
        } elseif ($this->type === 'url') {
            if (! is_image_url($this->source) && ! is_url($this->source)) {
                throw new Exception('Invalid image URL', 622);
            }
        }
        // Race condition
        if (! is_dir($this->destination)) {
            $base_dir = add_ending_slash(PATH_PUBLIC . explode('/', preg_replace('#' . PATH_PUBLIC . '#', '', $this->destination, 1))[0]);
            $base_perms = fileperms($base_dir);
            $old_umask = umask(0);
            $use_perms = $base_perms === false
                ? 0755
                : $base_perms;

            try {
                $make_destination = mkdir($this->destination, $use_perms, true);
                chmod($this->destination, $base_perms);
                umask($old_umask);
            } catch (Throwable) {
                $make_destination = is_dir($this->destination);
            }
            if (! $make_destination) {
                throw new Exception('Destination ' . $this->destination . ' is not a dir', 630);
            }
        }
        if (! is_readable($this->destination)) {
            throw new Exception("Can't read target destination dir", 631);
        }
        if (! is_writable($this->destination)) {
            throw new Exception("Can't write target destination dir", 632);
        }
        $this->destination = add_ending_slash($this->destination);
    }

    protected function panicExtension(string $filename)
    {
        if (
            ends_with('.php', $filename)
            || ends_with('.htaccess', $filename)) {
            throw new Exception(sprintf('Unwanted extension for %s', $filename), 600);
        }
        $extension = get_file_extension($filename);
        if (! in_array($extension, ImageService::getEnabledImageExtensions(), true)) {
            throw new Exception(sprintf('Unable to handle upload for %s', $filename), 600);
        }
    }

    protected function fetchSource(): void
    {
        if ($this->type === 'file') {
            if ($this->source['error'] !== UPLOAD_ERR_OK) {
                switch ($this->source['error']) {
                    case UPLOAD_ERR_INI_SIZE:
                        throw new Exception(
                            'File too big (UPLOAD_ERR_INI_SIZE)',
                            601
                        );
                    case UPLOAD_ERR_FORM_SIZE:
                        throw new Exception(
                            'File exceeds form max size (UPLOAD_ERR_FORM_SIZE)',
                            601
                        );
                    case UPLOAD_ERR_PARTIAL:
                        throw new Exception(
                            'File was partially uploaded (UPLOAD_ERR_PARTIAL)',
                            601
                        );
                    case UPLOAD_ERR_NO_FILE:
                        throw new Exception(
                            'No file was uploaded (UPLOAD_ERR_NO_FILE)',
                            601
                        );
                    case UPLOAD_ERR_NO_TMP_DIR:
                        throw new Exception(
                            'Missing temp folder (UPLOAD_ERR_NO_TMP_DIR)',
                            601
                        );
                    case UPLOAD_ERR_CANT_WRITE:
                        throw new Exception(
                            'System write error (UPLOAD_ERR_CANT_WRITE)',
                            601
                        );
                    case UPLOAD_ERR_EXTENSION:
                        throw new Exception(
                            'The upload was stopped (UPLOAD_ERR_EXTENSION)',
                            601
                        );
                }
            }
            if ($this->isFiles
                && ! is_uploaded_file($this->source['tmp_name'])
            ) {
                throw new Exception('Invalid source for file upload', 600);
            }
            $this->downstream = static::getTempNam($this->destination);

            try {
                $renamed = rename($this->source['tmp_name'], $this->downstream);
            } catch (Throwable) {
                $renamed = file_exists($this->downstream);
            }
            if (! $renamed) {
                throw new Exception('Unable to rename tmp_name to downstream', 622);
            }
        } elseif ($this->type === 'url') {
            $this->downstream = static::getTempNam($this->destination);
            fetch_url(
                $this->source,
                $this->downstream,
                $this->urlValidate->getCurlOptions()
            );
        }
        $this->source_filename = basename($this->type === 'file' ? $this->source['name'] : $this->source);
    }

    protected function validateSourceFile(): void
    {
        if (! file_exists($this->downstream)) {
            throw new Exception("Can't fetch target upload source (downstream)", 600);
        }
        $mimetype = get_mimetype($this->downstream);
        $this->mediaType = str_starts_with($mimetype, 'video/')
            ? 'video'
            : 'image';
        if (! $this->options['max_size']) {
            $this->options['max_size'] = self::getDefaultOptions()['max_size'];
        }
        if ($this->mediaType === 'video') {
            $extension = mime_to_extension($mimetype);
            if (! $this->isValidVideoMime($mimetype)) {
                throw new Exception('Invalid mimetype', 612);
            }
            if (! in_array($extension, $this->options['allowed_formats'], true)) {
                throw new Exception(sprintf('Disabled image format (%s)', $extension), 614);
            }
            if (filesize($this->downstream) > $this->options['max_size']) {
                throw new Exception('File too big - max ' . format_bytes($this->options['max_size']), 400);
            }
        }
        $this->source_image_fileinfo = $this->mediaType === 'video'
            ? get_video_fileinfo($this->downstream, $this->checksum)
            : get_image_fileinfo($this->downstream, $this->checksum);
        if ($this->source_image_fileinfo === []) {
            throw new Exception("Can't get uploaded file info", 610);
        }
        if ($this->source_image_fileinfo['width'] === ''
            || $this->source_image_fileinfo['height'] === ''
        ) {
            throw new Exception('Invalid image', 400);
        }
        if (! in_array($this->source_image_fileinfo['extension'], self::getAvailableImageFormats(), true)) {
            throw new Exception('Unavailable image format', 613);
        }
        if (! in_array($this->source_image_fileinfo['extension'], $this->options['allowed_formats'], true)) {
            throw new Exception(sprintf('Disabled image format (%s)', $this->source_image_fileinfo['extension']), 614);
        }
        if (! $this->isValidMime($this->source_image_fileinfo['mime'])) {
            throw new Exception('Invalid mimetype', 612);
        }
        if ($this->source_image_fileinfo['size'] > $this->options['max_size']) {
            throw new Exception('File too big - max ' . format_bytes($this->options['max_size']), 400);
        }
        if ($this->source_image_fileinfo['extension'] === 'bmp') {
            $this->ImageConvert = new ImageConvert($this->downstream, 'png', $this->downstream);
            $this->downstream = $this->ImageConvert->out();
            $this->source_image_fileinfo = get_image_fileinfo($this->downstream, $this->checksum);
        }
        if ($this->source_image_fileinfo['extension'] === 'webp'
            && is_animated_webp($this->downstream)
            && ! (imageManager()->driver instanceof ImagickDriver)
            && ! (imageManager()->driver instanceof VipsDriver)
        ) {
            throw new Exception('Animated WebP is not supported', 400);
        }
        if ($this->mediaType === 'video') {
            return;
        }

        if (Settings::get('arachnid')) {
            $arachnid = new ProjectArachnid(
                apiUsername: Settings::get('arachnid_api_username') ?? '',
                apiPassword: Settings::get('arachnid_api_password') ?? '',
                filePath: $this->downstream
            );
            if ($arachnid->isSuccess()) {
                $arachnid->assertIsAllowed();
            } else {
                throw new Exception(
                    'Error processing Project Arachnid Shield moderation'
                    . ': '
                    . $arachnid->errorMessage(),
                    600
                );
            }
        }
    }

    protected static function handleFlood(): array
    {
        if (! getSetting('flood_uploads_protection') || Login::isAdmin()) {
            return [];
        }
        $flood_limit = [];
        foreach (['minute', 'hour', 'day', 'week', 'month'] as $v) {
            $flood_limit[$v] = getSetting('flood_uploads_' . $v);
        }

        try {
            $query = <<<SQL
            SELECT
                COUNT(IF(image_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE), 1, NULL)) AS minute,
                COUNT(IF(image_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR), 1, NULL)) AS hour,
                COUNT(IF(image_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY), 1, NULL)) AS day,
                COUNT(IF(image_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 WEEK), 1, NULL)) AS week,
                COUNT(IF(image_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MONTH), 1, NULL)) AS month
            FROM `%table_prefix%images`
            WHERE image_uploader_ip = :ip
                AND image_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MONTH);
            SQL;
            $flood_db = DB::fetchSingleQuery($query, [
                ':ip' => get_client_ip(),
            ]);
        } catch (Exception) {
            $flood_db = [];
        }
        if ($flood_db === []) {
            return [];
        }
        $is_flood = false;
        $flood_by = '';
        foreach (['minute', 'hour', 'day', 'week', 'month'] as $v) {
            if ($flood_limit[$v] > 0 && ($flood_db[$v] ?? 0) >= $flood_limit[$v]) {
                $flood_by = $v;
                $is_flood = true;

                break;
            }
        }
        if ($is_flood) {
            if (getSetting('flood_uploads_notify') && ! (session()['flood_uploads_notify'][$flood_by] ?? false)) {
                try {
                    $logged_user = Login::getUser();
                    $message = strtr('Flooding IP <a href="' . get_public_url('search/images/?q=ip:%ip') . '">%ip</a>', [
                        '%ip' => get_client_ip(),
                    ]) . '<br>';
                    if ($logged_user !== []) {
                        $message .= 'User <a href="' . $logged_user['public_url'] . '">' . $logged_user['name'] . '</a><br>';
                    }
                    $message .= '<br>';
                    $message .= '<b>Uploads per time period</b><br>';
                    $message .= 'Minute: ' . $flood_db['minute'] . '<br>';
                    $message .= 'Hour: ' . $flood_db['hour'] . '<br>';
                    $message .= 'Week: ' . $flood_db['day'] . '<br>';
                    $message .= 'Month: ' . $flood_db['week'] . '<br>';
                    system_notification_email(
                        'Flood report IP ' . get_client_ip(),
                        $message,
                    );
                    $addValues = session()['flood_uploads_notify'] ?? [];
                    $addValues[$flood_by] = true;
                    sessionVar()->put('flood_uploads_notify', $addValues);
                } catch (Exception) {
                } // Silence
            }

            return [
                'flood' => true,
                'limit' => $flood_limit[$flood_by],
                'count' => $flood_db[$flood_by],
                'by' => $flood_by,
            ];
        }

        return [];
    }

    protected function isValidMime(string $mime): bool
    {
        if (str_starts_with($mime, 'video/')) {
            return $this->isValidVideoMime($mime);
        }

        return $this->isValidImageMime($mime);
    }

    protected function isValidImageMime(string $mime): bool
    {
        return preg_match("#image\/(gif|pjpeg|jpeg|png|x-png|bmp|x-ms-bmp|x-windows-bmp|webp|avif|jxl|x-jxl)$#", $mime) === 1;
    }

    protected function isValidVideoMime(string $mime): bool
    {
        return preg_match("#video\/(quicktime|mp4|webm)$#", $mime) === 1;
    }

    protected function isValidNamingOption(string $string): bool
    {
        return in_array($string, ['mixed', 'random', 'original'], true);
    }
}
