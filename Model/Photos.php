<?php
/**
 * SMCstylus_Reviews – Customer photos of a review (table smcstylus_review_photo, files in
 * pub/media/smcstylus/reviews/<a>/<b>/).
 *
 * An upload is accepted only when it is within the count and size limits, its content (finfo) and its decoded image
 * (getimagesize) are of an allowed type, and GD can read it. It is then drawn again into a new JPEG: the camera data
 * (EXIF, GPS) is not copied, the EXIF orientation is applied first, the long side is at most 1600 px, and a 480 px
 * thumbnail is written next to it ("-t" before ".jpg"). File names are random; the original name is never kept.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Filesystem;
use Magento\Framework\UrlInterface;
use Magento\Review\Model\Review;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Reviews\Model\Config\Source\PhotoTypes;

class Photos
{
    public const TABLE = 'smcstylus_review_photo';
    public const DIR = 'smcstylus/reviews/';
    public const MAX_SIDE = 1600;
    public const THUMB_SIDE = 480;
    /** Larger images are refused before decoding (memory) */
    public const MAX_PIXELS = 40000000;
    public const QUALITY = 85;

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Filesystem $filesystem,
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config
    ) {
    }

    /**
     * One entry of a PHP upload field (multiple or not) per file: [tmp_name, size, error].
     *
     * @return array<int, array{tmp_name: string, size: int, error: int}>
     */
    public static function files(mixed $upload): array
    {
        if (!is_array($upload)) {
            return [];
        }
        // raw $_FILES shape: ['tmp_name' => [...], 'size' => [...], ...]
        if (isset($upload['tmp_name'])) {
            $upload = is_array($upload['tmp_name'])
                ? array_map(null, $upload['tmp_name'], (array)($upload['size'] ?? []), (array)($upload['error'] ?? []), (array)($upload['name'] ?? []))
                : [[$upload['tmp_name'], $upload['size'] ?? 0, $upload['error'] ?? UPLOAD_ERR_NO_FILE, $upload['name'] ?? '']];
            $upload = array_map(fn($f) => ['tmp_name' => $f[0], 'size' => $f[1], 'error' => $f[2], 'name' => $f[3]], $upload);
        }
        $out = [];
        foreach ($upload as $f) {
            if (is_array($f) && (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $out[] = ['tmp_name' => (string)($f['tmp_name'] ?? ''), 'size' => (int)($f['size'] ?? 0), 'error' => (int)($f['error'] ?? 0),
                    'name' => is_string($f['name'] ?? null) ? $f['name'] : ''];
            }
        }

        return $out;
    }

    /**
     * Checks one file: [type, width, height] when it may be added, else the reason it may not.
     *
     * @return array{0: string, 1: int, 2: int}|string
     */
    public function check(string $path, int $size, int $error, int $storeId, string $name = ''): array|string
    {
        $types = $this->config->photoTypes($storeId);
        $allowed = implode(', ', array_map('strtoupper', $types));
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $size > $this->config->photosMaxBytes($storeId)) {
            return (string)__('it is larger than %1 MB', $this->config->photosMaxBytes($storeId) / 1048576);
        }
        if ($error !== UPLOAD_ERR_OK || $size <= 0 || !is_file($path)) {
            return (string)__('the upload failed');
        }
        // the name's extension, the first bytes, the content type (finfo) and the decoded image must all agree
        $mime = (string)(new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $type = array_search($mime, PhotoTypes::MIME, true);
        $info = @getimagesize($path);
        $head = (string)@file_get_contents($path, false, null, 0, 16);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($type === false || !in_array($type, $types, true) || !$info || ($info['mime'] ?? '') !== $mime
            || !preg_match(PhotoTypes::MAGIC[$type], $head)
            || ($name !== '' && !in_array($ext, PhotoTypes::EXTENSIONS[$type], true))) {
            return (string)__('it is not a photo of an allowed type (%1)', $allowed);
        }
        [$w, $h] = $info;
        if ($w < 1 || $h < 1 || $w * $h > self::MAX_PIXELS) {
            return (string)__('the image is too large (%1 megapixels at most)', self::MAX_PIXELS / 1000000);
        }

        return [$type, (int)$w, (int)$h];
    }

    /**
     * Adds the files to a review, in their order, up to the limit of the store view.
     *
     * @param array<int, array{tmp_name: string, size: int, error: int}> $files
     * @return array{added: int, rejected: array<int, string>} rejected = photo number (1-based) => reason
     */
    public function add(int $reviewId, array $files, int $storeId): array
    {
        $max = $this->config->photosMax($storeId);
        $added = 0;
        $rejected = [];
        $db = $this->resource->getConnection();
        foreach (array_values($files) as $i => $f) {
            if ($added >= $max) {
                $rejected[$i + 1] = (string)__('%1 photos at most', $max);
                continue;
            }
            $checked = $this->check($f['tmp_name'], $f['size'], $f['error'], $storeId, (string)($f['name'] ?? ''));
            if (is_string($checked)) {
                $rejected[$i + 1] = $checked;
                continue;
            }
            $saved = $this->store($f['tmp_name'], $checked[0]);
            if (!$saved) {
                $rejected[$i + 1] = (string)__('the image could not be read');
                continue;
            }
            $db->insert($this->resource->getTableName(self::TABLE), [
                'review_id' => $reviewId, 'file' => $saved[0], 'width' => $saved[1], 'height' => $saved[2], 'sort' => $added,
            ]);
            $added++;
        }

        return ['added' => $added, 'rejected' => $rejected];
    }

    /**
     * Writes the re-encoded photo and its thumbnail: [file relative to DIR, width, height], null when GD cannot read it.
     *
     * @return array{0: string, 1: int, 2: int}|null
     */
    public function store(string $path, string $type): ?array
    {
        $src = match ($type) {
            'jpg' => @imagecreatefromjpeg($path),
            'png' => @imagecreatefrompng($path),
            default => false,
        };
        if (!$src) {
            return null;
        }
        if ($type === 'jpg') {
            $src = self::orient($src, self::orientation($path));
        }
        $name = bin2hex(random_bytes(16));
        $file = $name[0] . '/' . $name[1] . '/' . $name . '.jpg';
        $media = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $media->create(self::DIR . $name[0] . '/' . $name[1]);
        $full = self::fit($src, self::MAX_SIDE);
        $thumb = self::fit($src, self::THUMB_SIDE);
        $w = imagesx($full);
        $h = imagesy($full);
        $ok = imagejpeg($full, $media->getAbsolutePath(self::DIR . $file), self::QUALITY)
            && imagejpeg($thumb, $media->getAbsolutePath(self::DIR . self::thumb($file)), 80);
        if (!$ok) {
            $this->removeFiles([$file]);
            return null;
        }

        return [$file, $w, $h];
    }

    /**
     * The image redrawn on a white canvas (transparency flattened), the long side at most $max.
     */
    public static function fit(\GdImage $src, int $max): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagealphablending($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $dst;
    }

    /**
     * The EXIF orientation (1-8) of a JPEG, read from its APP1 segment without the exif extension; 1 when absent.
     */
    public static function orientation(string $path): int
    {
        $data = (string)@file_get_contents($path, false, null, 0, 262144);
        if (!str_starts_with($data, "\xFF\xD8")) {
            return 1;
        }
        $pos = 2;
        $len = strlen($data);
        while ($pos + 4 <= $len && $data[$pos] === "\xFF") {
            $marker = ord($data[$pos + 1]);
            $size = unpack('n', substr($data, $pos + 2, 2))[1];
            if ($marker === 0xDA || $size < 2) {
                break; // image data: no EXIF before it
            }
            if ($marker === 0xE1 && substr($data, $pos + 4, 6) === "Exif\0\0") {
                $tiff = substr($data, $pos + 10, $size - 8);
                $le = str_starts_with($tiff, 'II');
                $u16 = static fn(int $o): int => $o + 2 <= strlen($tiff) ? unpack($le ? 'v' : 'n', substr($tiff, $o, 2))[1] : 0;
                $u32 = static fn(int $o): int => $o + 4 <= strlen($tiff) ? unpack($le ? 'V' : 'N', substr($tiff, $o, 4))[1] : 0;
                $ifd = $u32(4);
                for ($i = 0, $n = $u16($ifd); $i < $n; $i++) {
                    $entry = $ifd + 2 + $i * 12;
                    if ($u16($entry) === 0x0112) {
                        $v = $u16($entry + 8);
                        return $v >= 1 && $v <= 8 ? $v : 1;
                    }
                }
                return 1;
            }
            $pos += 2 + $size;
        }

        return 1;
    }

    /**
     * The image turned the way the camera meant it (EXIF orientation 1-8).
     */
    public static function orient(\GdImage $im, int $orientation): \GdImage
    {
        if (in_array($orientation, [3, 5, 6, 7, 8], true)) {
            $im = imagerotate($im, [3 => 180, 5 => -90, 6 => -90, 7 => 90, 8 => 90][$orientation], 0);
        }
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($im, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($im, IMG_FLIP_VERTICAL);
        }

        return $im;
    }

    public static function thumb(string $file): string
    {
        return substr($file, 0, -4) . '-t.jpg';
    }

    /**
     * Photos of the given reviews, in their order: review_id => list of photos. Callers pass approved reviews only.
     *
     * @param int[] $reviewIds
     * @return array<int, array<int, array{id: int, url: string, thumb: string, width: int, height: int}>>
     */
    public function forReviews(array $reviewIds): array
    {
        $reviewIds = array_values(array_filter(array_map('intval', $reviewIds)));
        if (!$reviewIds) {
            return [];
        }
        $db = $this->resource->getConnection();
        $rows = $db->fetchAll($db->select()->from($this->resource->getTableName(self::TABLE))
            ->where('review_id IN (?)', $reviewIds)->order(['review_id', 'sort', 'photo_id']));
        $out = [];
        foreach ($rows as $row) {
            $out[(int)$row['review_id']][] = $this->row($row);
        }

        return $out;
    }

    /**
     * The latest photos of the approved reviews of a product on a store view (theme 7 tile).
     *
     * @return array<int, array{id: int, url: string, thumb: string, width: int, height: int}>
     */
    public function forProduct(int $productId, int $storeId, int $limit): array
    {
        $db = $this->resource->getConnection();
        $rows = $db->fetchAll($db->select()
            ->from(['p' => $this->resource->getTableName(self::TABLE)])
            ->join(['r' => $this->resource->getTableName('review')], 'r.review_id = p.review_id', [])
            ->join(['rs' => $this->resource->getTableName('review_store')], 'rs.review_id = r.review_id', [])
            ->where('r.entity_pk_value = ?', $productId)
            ->where('r.status_id = ?', Review::STATUS_APPROVED)
            ->where('rs.store_id = ?', $storeId)
            ->order(['r.created_at DESC', 'p.sort'])
            ->limit($limit));

        return array_map([$this, 'row'], $rows);
    }

    /**
     * Files of a review (relative to DIR), for removal after the review is deleted.
     *
     * @return string[]
     */
    public function filesOf(int $reviewId): array
    {
        $db = $this->resource->getConnection();

        return $db->fetchCol($db->select()->from($this->resource->getTableName(self::TABLE), 'file')->where('review_id = ?', $reviewId));
    }

    /**
     * Deletes photos (rows and files) of one review.
     *
     * @param int[] $photoIds
     */
    public function delete(int $reviewId, array $photoIds): int
    {
        $photoIds = array_values(array_filter(array_map('intval', $photoIds)));
        if (!$photoIds) {
            return 0;
        }
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);
        $where = ['review_id = ?' => $reviewId, 'photo_id IN (?)' => $photoIds];
        $files = $db->fetchCol($db->select()->from($table, 'file')->where('review_id = ?', $reviewId)->where('photo_id IN (?)', $photoIds));
        $n = $db->delete($table, $where);
        $this->removeFiles($files);

        return $n;
    }

    /**
     * @param string[] $files relative to DIR
     */
    public function removeFiles(array $files): void
    {
        $media = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        foreach ($files as $file) {
            if (!preg_match('#^[0-9a-f]/[0-9a-f]/[0-9a-f]{32}\.jpg$#', $file)) {
                continue; // never a path outside the photo folders
            }
            foreach ([$file, self::thumb($file)] as $f) {
                if ($media->isFile(self::DIR . $f)) {
                    $media->delete(self::DIR . $f);
                }
                // copies other modules make next to it (photo.jpg.webp of an image optimiser)
                foreach (glob($media->getAbsolutePath(self::DIR . $f) . '.*') ?: [] as $copy) {
                    $media->delete($media->getRelativePath($copy));
                }
            }
        }
    }

    /**
     * `bin/magento smcstylus:reviews:photos-clean`: deletes the photo files that no row points to any more (a review
     * removed with its product: the rows go by foreign key, the files stay), the copies made next to them, then the
     * empty photo folders. Only names this module writes are touched; files younger than an hour are left alone
     * (an upload writes its files just before its row).
     *
     * @return array{files: string[], bytes: int, folders: string[]} relative to DIR
     */
    public function clean(bool $dryRun = false): array
    {
        $root = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA)->getAbsolutePath(self::DIR);
        $out = ['files' => [], 'bytes' => 0, 'folders' => []];
        if (!is_dir($root)) {
            return $out;
        }
        $db = $this->resource->getConnection();
        $known = array_flip($db->fetchCol($db->select()->from($this->resource->getTableName(self::TABLE), 'file')));
        $left = [];
        foreach (glob($root . '[0-9a-f]/[0-9a-f]', GLOB_ONLYDIR) ?: [] as $dir) {
            $folder = substr($dir, strlen($root));
            $left[$folder] = 0;
            foreach (scandir($dir) ?: [] as $name) {
                if ($name === '.' || $name === '..') {
                    continue;
                }
                $path = $dir . '/' . $name;
                $mine = preg_match('#^([0-9a-f]{32})(?:-t)?\.jpg(?:\..+)?$#', $name, $m) && is_file($path);
                if (!$mine || isset($known[$folder . '/' . $m[1] . '.jpg']) || filemtime($path) > time() - 3600) {
                    $left[$folder]++;
                    continue;
                }
                $out['files'][] = $folder . '/' . $name;
                $out['bytes'] += (int)filesize($path);
                if (!$dryRun) {
                    unlink($path);
                }
            }
        }
        foreach ($left as $folder => $n) {
            if ($n === 0) {
                $out['folders'][] = $folder;
                if (!$dryRun) {
                    rmdir($root . $folder);
                }
            }
        }
        foreach (glob($root . '[0-9a-f]', GLOB_ONLYDIR) ?: [] as $dir) {
            $folder = substr($dir, strlen($root));
            $inside = array_diff(scandir($dir) ?: [], ['.', '..']);
            $gone = array_filter($inside, fn($sub) => in_array($folder . '/' . $sub, $out['folders'], true));
            if (count($inside) === count($gone)) {
                $out['folders'][] = $folder;
                if (!$dryRun) {
                    rmdir($dir);
                }
            }
        }

        return $out;
    }

    public function url(string $file): string
    {
        return $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . self::DIR . $file;
    }

    private function row(array $row): array
    {
        return [
            'id' => (int)$row['photo_id'],
            'url' => $this->url((string)$row['file']),
            'thumb' => $this->url(self::thumb((string)$row['file'])),
            'width' => (int)$row['width'],
            'height' => (int)$row['height'],
        ];
    }
}
