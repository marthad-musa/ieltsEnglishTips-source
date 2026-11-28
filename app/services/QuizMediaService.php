<?php

namespace Service;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class QuizMediaService {
  private const MAX_AUDIO_BYTES = 20971520;

  public function uploadAudio(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
      || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
      throw new \InvalidArgumentException('Choose a valid audio file to upload.');
    }

    $size = filesize($file['tmp_name']);
    if ($size === false || $size <= 0 || $size > self::MAX_AUDIO_BYTES) {
      throw new \InvalidArgumentException('Audio files must be no larger than 20 MB.');
    }
    if (!class_exists(\finfo::class)) {
      throw new \RuntimeException('The server MIME inspection extension is unavailable.');
    }

    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = [
      'audio/mpeg' => 'mp3',
      'audio/mp3' => 'mp3',
      'audio/ogg' => 'ogg',
      'audio/wav' => 'wav',
    ];
    if (!is_string($mime) || !isset($extensions[$mime])) {
      throw new \InvalidArgumentException('Use an MP3, OGG, or WAV audio file.');
    }

    $directory = $this->storageDirectory();
    $this->ensureStorageDirectory($directory);
    $key = bin2hex(random_bytes(32)) . '.' . $extensions[$mime];
    $destination = $directory . DIRECTORY_SEPARATOR . $key;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
      throw new \RuntimeException('The audio file could not be stored.');
    }

    return $key;
  }

  public function expandMultipleUpload(array $uploads): array {
    if (!isset($uploads['name'], $uploads['tmp_name'], $uploads['error'], $uploads['size'])
      || !is_array($uploads['name']) || !is_array($uploads['tmp_name'])
      || !is_array($uploads['error']) || !is_array($uploads['size'])) {
      return [];
    }

    $files = [];
    foreach ($uploads['name'] as $index => $name) {
      $files[(int)$index] = [
        'name' => is_string($name) ? $name : '',
        'tmp_name' => $uploads['tmp_name'][$index] ?? '',
        'error' => $uploads['error'][$index] ?? UPLOAD_ERR_NO_FILE,
        'size' => $uploads['size'][$index] ?? 0,
      ];
    }
    return $files;
  }

  public function isStoredKey($key): bool {
    $path = $this->pathForKey($key);
    if ($path === null) {
      return false;
    }
    return is_file($path) && is_readable($path);
  }

  public function deleteStoredKey($key): void {
    if (!is_string($key) || strncmp($key, 'legacy:', 7) === 0) {
      return;
    }
    $path = $this->pathForKey($key);
    if ($path === null) {
      return;
    }
    if (is_file($path) && !unlink($path)) {
      error_log('Quiz media cleanup failed for a stored audio file.');
    }
  }

  public function streamStoredKey($key): bool {
    $path = $this->pathForKey($key);
    if ($path === null || !is_file($path) || !is_readable($path)) {
      return false;
    }
    if (!class_exists(\finfo::class)) {
      error_log('Quiz media MIME inspection is unavailable.');
      return false;
    }
    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($path);
    if (!in_array($mime, ['audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/wav'], true)) {
      error_log('Quiz media MIME type changed after upload.');
      return false;
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($path));
    header('Content-Disposition: inline; filename="' . basename($path) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=300');
    $handle = fopen($path, 'rb');
    if ($handle === false) {
      return false;
    }
    fpassthru($handle);
    fclose($handle);
    return true;
  }

  private function storageDirectory(): string {
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage'
      . DIRECTORY_SEPARATOR . 'quiz-media';
  }

  private function ensureStorageDirectory(string $directory): void {
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
      throw new \RuntimeException('The audio storage directory could not be created.');
    }
    if (DIRECTORY_SEPARATOR === '/') {
      clearstatcache(true, $directory);
      $permissions = fileperms($directory);
      if ($permissions === false || (($permissions & 0777) !== 0755 && !chmod($directory, 0755))) {
        throw new \RuntimeException('The audio storage directory permissions could not be set to 0755.');
      }
    }
    if (!is_writable($directory)) {
      throw new \RuntimeException('The audio storage directory is not writable.');
    }
  }

  private function pathForKey($key): ?string {
    if (!is_string($key)) {
      return null;
    }
    if (preg_match('/^[a-f0-9]{64}\.(mp3|ogg|wav)$/', $key)) {
      return $this->storageDirectory() . DIRECTORY_SEPARATOR . $key;
    }
    if (preg_match('/^legacy:([A-Za-z0-9._-]+\.mp3)$/', $key, $matches)) {
      return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public_html'
        . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'questions'
        . DIRECTORY_SEPARATOR . 'audio' . DIRECTORY_SEPARATOR . $matches[1];
    }
    return null;
  }
}
