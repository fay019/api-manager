<?php

namespace App\Services\Installation;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use RuntimeException;

class SetupSession
{
    protected string $storagePath;

    protected ?string $token = null;

    protected array $data = [];

    public function __construct()
    {
        $configuredPath = (string) config('installation.wizard.session.storage_path', 'storage/app/setup');
        $this->storagePath = str_starts_with($configuredPath, DIRECTORY_SEPARATOR)
            ? $configuredPath
            : base_path($configuredPath);

        if (! is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0700, true);
        }

        // On cherche le token dans le paramètre d'URL d'abord, puis dans le cookie
        $this->token = request()->query('setup_token') ?? request()->cookie('api_manager_setup_token');

        if ($this->token) {
            $this->load();
        }
    }

    /**
     * Initialise une nouvelle session de setup.
     */
    public function initialize(): string
    {
        $this->token = Str::uuid()->toString();
        $this->data = [
            'created_at' => now()->toDateTimeString(),
            'csrf_secret' => Str::random(40),
        ];
        $this->save();

        \Log::channel('installation')->info('Setup session initialized');

        // On force le cookie immédiatement pour les redirections suivantes
        // Utilisation de Cookie::queue pour que Laravel l'ajoute à la réponse
        Cookie::queue(
            'api_manager_setup_token',
            $this->token,
            120,
            '/',
            null,
            request()->isSecure(),
            true,
            false,
            'Lax'
        );

        return $this->token;
    }

    /**
     * Charge les données depuis le fichier JSON.
     */
    protected function load(): void
    {
        $filename = $this->getFilename();
        if (file_exists($filename)) {
            // Vérifier le TTL (2 heures)
            if (filemtime($filename) < time() - 7200) {
                \Log::channel('installation')->warning('Setup session expired');
                @unlink($filename);
                $this->token = null;
                $this->data = [];

                return;
            }

            $content = file_get_contents($filename);
            $this->data = json_decode($content, true) ?: [];

            if (empty($this->data)) {
                \Log::channel('installation')->warning('Setup session is empty or invalid');
            }
        } else {
            \Log::channel('installation')->warning('Setup session not found');
        }
    }

    /**
     * Sauvegarde les données dans le fichier JSON.
     */
    public function save(): void
    {
        if (! $this->token) {
            return;
        }

        $filename = $this->getFilename();
        $result = file_put_contents($filename, json_encode($this->data), LOCK_EX);

        if ($result === false) {
            \Log::error('❌ Impossible d\'écrire le fichier de session setup', [
                'filename' => $filename,
            ]);

            return;
        }

        @chmod($filename, 0600);
    }

    /**
     * Récupère une valeur de la session de setup.
     */
    public function get(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * Définit une valeur dans la session de setup.
     */
    public function set(string $key, $value): void
    {
        $this->data[$key] = $value;
        $this->save();
    }

    /**
     * Store a credential encrypted with a key derived from the setup session token.
     */
    public function setSecret(string $key, ?string $value): void
    {
        $this->data[$key] = $value === null || $value === ''
            ? $value
            : $this->secretEncrypter()->encryptString($value);
        $this->save();
    }

    /**
     * Read an encrypted credential. Plain values from older setup sessions remain readable.
     */
    public function getSecret(string $key, ?string $default = null): ?string
    {
        $value = $this->data[$key] ?? null;

        if ($value === null || $value === '') {
            return $value ?? $default;
        }

        try {
            return $this->secretEncrypter()->decryptString((string) $value);
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    /**
     * Récupère toutes les données.
     */
    public function all(): array
    {
        return $this->data;
    }

    /**
     * Supprime la session et le fichier.
     */
    public function flush(): void
    {
        if ($this->token && file_exists($this->getFilename())) {
            @unlink($this->getFilename());
        }
        $this->token = null;
        $this->data = [];
    }

    /**
     * Retourne le chemin du fichier pour le token actuel.
     */
    protected function getFilename(): string
    {
        return $this->storagePath.'/progress_'.hash('sha256', $this->token).'.json';
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function getCsrfToken(): ?string
    {
        return $this->data['csrf_secret'] ?? null;
    }

    private function secretEncrypter(): Encrypter
    {
        if (! $this->token) {
            throw new RuntimeException('Cannot encrypt setup secrets without a setup session token.');
        }

        return new Encrypter(
            hash('sha256', 'setup-secret:'.$this->token, true),
            'AES-256-CBC',
        );
    }
}
