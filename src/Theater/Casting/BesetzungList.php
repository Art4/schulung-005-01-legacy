<?php

declare(strict_types=1);

namespace Theater\Casting;

use PDO;
use Theater\Disposition\DispositionSupport;
use Theater\Persistence\Db;

/**
 * Besetzung index view model formerly inline in {@see BesetzungController::indexAction()}
 * and query blocks in casting-view.php.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
final class BesetzungList
{
    /**
     * @return array{
     *     probe: array<string, mixed>|null,
     *     roles: list<array<string, mixed>>,
     *     abdeckungen: list<array{id: mixed, name: mixed, candidates: list<array<string, mixed>>, cover: mixed}>,
     *     dayProbes: list<array<string, mixed>>,
     *     probeLanguage: mixed
     * }
     */
    public function load(PDO $d, string $day, int $id): array
    {
        $probe = $id ? (new Db())->one($d, 'SELECT * FROM rehearsal WHERE id=?', [$id]) : null;
        /** @var list<array<string, mixed>> $roles */
        $roles = (new Db())->q($d, 'SELECT r.*,p.name AS prod,a.name AS erst,b.name AS zweit FROM role r JOIN production p ON p.id=r.production
            LEFT JOIN person a ON a.id=r.active LEFT JOIN person b ON b.id=r.alternate ORDER BY p.id,r.id')->fetchAll();

        return [
            'probe' => $probe,
            'roles' => $roles,
            'abdeckungen' => $probe ? $this->abdeckungenFuerProbe($d, $probe) : [],
            'dayProbes' => $this->probenMitRollenbestellung($d, $day),
            'probeLanguage' => $probe ? (new DispositionSupport())->sprache($d, $probe) : null,
        ];
    }

    /**
     * @param array<string, mixed> $probe
     *
     * @return list<array{id: mixed, name: mixed, candidates: list<array<string, mixed>>, cover: mixed}>
     */
    private function abdeckungenFuerProbe(PDO $d, array $probe): array
    {
        $out = [];
        foreach ((new Db())->q($d, 'SELECT DISTINCT r.id,r.name FROM slot s JOIN role r ON r.id=s.role WHERE s.rehearsal=? ORDER BY r.name', [$probe['id']]) as $x) {
            /** @var array<string, mixed> $x */
            /** @var list<array<string, mixed>> $candidates */
            $candidates = (new Db())->q($d, 'SELECT DISTINCT p.id,p.name FROM qual q JOIN person p ON p.id=q.person WHERE q.role=? ORDER BY p.name', [$x['id']])->fetchAll();
            $cov = (new Db())->one($d, 'SELECT person FROM cover WHERE rehearsal=? AND role=?', [$probe['id'], $x['id']]);
            $out[] = [
                'id' => $x['id'],
                'name' => $x['name'],
                'candidates' => $candidates,
                'cover' => $cov['person'] ?? null,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function probenMitRollenbestellung(PDO $d, string $day): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = (new Db())->q($d, 'SELECT DISTINCT r.id,r.title,r.start FROM rehearsal r JOIN slot s ON s.rehearsal=r.id
            WHERE r.day=? AND s.role IS NOT NULL ORDER BY r.start', [$day])->fetchAll();

        return $rows;
    }
}
