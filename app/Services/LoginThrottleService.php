<?php

namespace App\Services;

use App\Domain\Contracts\LoginAttemptRepositoryInterface;

class LoginThrottleService
{
    public const WINDOW_SECONDS = 900;
    public const MAX_PER_USERNAME = 5;
    public const MAX_PER_IP = 20;

    private LoginAttemptRepositoryInterface $attempts;

    public function __construct(LoginAttemptRepositoryInterface $attempts)
    {
        $this->attempts = $attempts;
    }

    // Registra el intento antes de verificar la contraseña y cuenta incluyéndolo. Si se comprobara
    // primero y se registrara después, N peticiones en paralelo pasarían todas el control antes de
    // que ninguna dejara su fila. El intento rechazado se borra para que el bloqueo siga venciendo
    // WINDOW_SECONDS después del último intento permitido y no se prolongue con cada rechazo.
    public function attempt(string $username, string $ip): bool
    {
        $username = $this->normalize($username);

        $this->attempts->purgeOlderThan(self::WINDOW_SECONDS);
        $id = $this->attempts->recordAttempt($username, $ip);

        $exceeded = $this->attempts->countByUsername($username, self::WINDOW_SECONDS) > self::MAX_PER_USERNAME
            || $this->attempts->countByIp($ip, self::WINDOW_SECONDS) > self::MAX_PER_IP;
        if ($exceeded) {
            $this->attempts->deleteById($id);
        }

        return !$exceeded;
    }

    public function reset(string $username): void
    {
        $this->attempts->clearForUsername($this->normalize($username));
    }

    // Se limita por el texto tecleado, exista o no el usuario, para no revelar cuentas válidas.
    private function normalize(string $username): string
    {
        return mb_substr(mb_strtolower(trim($username)), 0, 255);
    }
}
