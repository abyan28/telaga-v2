<?php

namespace App\Support;

final class Teks
{
    /**
     * "wali@example.com" -> "w***@example.com" (tanpa membocorkan alamat penuh).
     */
    public static function samarkanEmail(string $email): string
    {
        [$lokal, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($lokal, 0, 1).'***@'.$domain;
    }
}
