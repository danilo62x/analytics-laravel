<?php

namespace App\Support;

/**
 * Autenticação fictícia (espelha analytics/react stores/auth.ts).
 *
 * Qualquer e-mail/senha não vazios entram. A conta sugerida
 * (analista@prisma.com / demo123) aparece na tela de login.
 */
class MockUsers
{
    public const DEMO_EMAIL = 'analista@prisma.com';
    public const DEMO_PASSWORD = 'demo123';

    /**
     * @return array{id:int,name:string,email:string,role:string,project:string}|null
     */
    public function authenticate(string $email, string $password): ?array
    {
        if ($email === '' || $password === '') {
            return null;
        }

        $isDemo = $email === self::DEMO_EMAIL;
        $handle = explode('@', $email)[0] ?: 'Analista';
        $raw = trim(preg_replace('/[._-]/', ' ', $handle)) ?: 'Analista';
        $name = $isDemo ? 'Marina Duarte' : mb_strtoupper(mb_substr($raw, 0, 1)).mb_substr($raw, 1);

        return [
            'id' => 1,
            'name' => $name,
            'email' => $email,
            'role' => 'Analista de produto',
            'project' => 'Prisma — Produção',
        ];
    }

    /** @return array<string,mixed> */
    public function register(string $name, string $email, string $project = ''): array
    {
        return [
            'id' => 1,
            'name' => $name,
            'email' => $email,
            'role' => 'Analista de produto',
            'project' => $project,
        ];
    }
}
