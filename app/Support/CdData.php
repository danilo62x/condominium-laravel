<?php

namespace App\Support;

/**
 * Portaria — dados fictícios da gestão de condomínio.
 *
 * Porte 1:1 de `condominium/react/src/data/mock.ts`. Os valores em dinheiro
 * nascem de um PRNG de semente fixa (`mulberry32(20260823)`) e por isso são
 * constantes: aqui estão gravados literalmente. Toda data é recalculada a
 * partir de `self::rel()` — dias/hora relativos a "agora" — para a cota
 * vencida, a assembleia em votação e o prazo da ocorrência continuarem
 * fazendo sentido em qualquer dia que o Laravel for aberto.
 *
 * Invariantes preservadas:
 *  - a soma das 48 frações ideais fecha 1.000.000 ppm (100,0000%);
 *  - `status` de uma cota NUNCA grava `vencida` — é sempre derivado no
 *    cliente (`resources/js/app.js`) a partir de `dueAt` + `paidAt`;
 *  - juros/multa nunca são gravados fora da baixa (`interest` fica 0
 *    enquanto a cota está em aberto/vencida);
 *  - nenhuma reserva bloqueante se sobrepõe na mesma área/data/horário;
 *  - imagens sempre por semente determinística (Unsplash), nunca picsum.
 */
class CdData
{
    public const DEMO_EMAIL = 'sindico@portaria.com';
    public const DEMO_PASSWORD = 'demo123';

    /** Tipos de unidade, na ordem em que aparecem nas telas. */
    public const UNIT_KINDS = ['apartamento', 'cobertura', 'loja', 'garagem'];
    /** Papéis de pessoa. */
    public const PERSON_ROLES = ['proprietario', 'morador', 'sindico', 'zelador', 'conselho'];
    /** Situações gravadas de uma cota — `vencida` NUNCA aparece aqui: é derivada. */
    public const DUE_STATUSES = ['aberta', 'paga', 'vencida', 'acordo'];
    public const BOOKING_STATUSES = ['solicitada', 'aprovada', 'recusada', 'cancelada'];
    public const TICKET_STATUSES = ['aberta', 'em-andamento', 'resolvida', 'cancelada'];
    public const PRIORITIES = ['baixa', 'media', 'alta'];
    public const TICKET_KINDS = ['manutencao', 'barulho', 'seguranca', 'limpeza', 'outro'];
    public const NOTICE_CATEGORIES = ['manutencao', 'seguranca', 'evento', 'geral'];
    /** Prazo de atendimento por prioridade, em dias corridos. */
    public const SLA_DAYS = ['alta' => 1, 'media' => 3, 'baixa' => 7];

    /** Conteúdo fixo do site público. */
    public const HOME_SEEDS = ['hero' => 'fachada-predio', 'about' => 'hall-entrada'];
    public const HOW_STEPS = ['request', 'check', 'approve'];
    public const CONTACT_CHANNELS = ['office', 'concierge', 'emergency'];

    // ---- Imagens (Unsplash por seed — nunca picsum.photos) --------------
    private const IMG = [
        'city' => ['1477959858617-67f85cf4f1df', '1496568816309-51d7c20e3b21', '1480714378408-67cf0d13bc1b'],
        'work' => ['1497366216548-37526070297c', '1497366811353-6870744d04b2', '1542744173-8e7e53415bb0', '1568992687947-868a62a9f521', '1521737711867-e3b97375f902', '1504384308090-c894fdcc538d', '1560264280-88b68371db39', '1486312338219-ce68d2c6f44d', '1521791136064-7986c2920216', '1560472354-b33ff0c44a43', '1516321318423-f06f85e504b3', '1600880292203-757bb62b4baf'],
        'people' => ['1500648767791-00dcc994a43e', '1494790108377-be9c29b29330', '1507003211169-0a1dd7228f2d', '1438761681033-6461ffad8d80', '1633332755192-727a05c4013d', '1573496359142-b8d87734a5a2'],
    ];

    /** @var array<string,mixed> */
    private static array $cache = [];

    // =====================================================================
    // Relógio — cada data é relativa a "agora"; nunca literal.
    // =====================================================================

    /** `Y-m-d\TH:i:s.000\Z` a partir de hoje +/- dias, na hora informada. */
    private static function rel(int $days, int $hour = 12, int $minute = 0, int $second = 0): string
    {
        $d = (new \DateTimeImmutable('now'))
            ->setTime($hour, $minute, $second)
            ->modify(($days >= 0 ? '+' : '-') . abs($days) . ' days');

        return $d->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.000\Z');
    }

    /** `Y-m-d` a partir de hoje +/- dias (reservas — sem componente de hora). */
    private static function dateOffset(int $days): string
    {
        return (new \DateTimeImmutable('now'))
            ->modify(($days >= 0 ? '+' : '-') . abs($days) . ' days')
            ->format('Y-m-d');
    }

    /** Competência `Y-m-DDT12:00:00.000Z` (lançamentos — dia fixo do PRNG). */
    private static function competenceDate(string $competence, int $day, int $hour = 12): string
    {
        return sprintf('%s-%02dT%02d:00:00.000Z', $competence, $day, $hour);
    }

    /**
     * As 3 competências `Y-m`, da mais antiga para a mais nova — sempre
     * relativas ao mês corrente (espelha `competenceOf()` de lib/clock.ts).
     */
    public static function competences(): array
    {
        return self::$cache['competences'] ??= [
            self::competenceOf(-2),
            self::competenceOf(-1),
            self::competenceOf(0),
        ];
    }

    /** Competência corrente (mês atual). */
    public static function currentCompetence(): string
    {
        return self::competences()[2];
    }

    /** Última competência fechada — referência da prestação de contas. */
    public static function closedCompetence(): string
    {
        return self::competences()[1];
    }

    private static function competenceOf(int $offsetMonths): string
    {
        $d = (new \DateTimeImmutable('first day of this month'))
            ->modify(($offsetMonths >= 0 ? '+' : '-') . abs($offsetMonths) . ' months');

        return $d->format('Y-m');
    }

    // ---- Imagens ----------------------------------------------------------
    private static function imgHash(string $s): int
    {
        $h = 0;
        foreach (str_split($s) as $ch) {
            $h = ($h * 31 + ord($ch)) & 0xFFFFFFFF;
        }

        return $h;
    }

    private static function imgCategory(string $seed): string
    {
        $s = mb_strtolower($seed);
        if (preg_match('/avatar|conselho|morador|people|person|profile|sindico|staff|team|user|zelador/u', $s)) {
            return 'people';
        }
        if (preg_match('/coworking|escritorio|reuniao|sala|work/u', $s)) {
            return 'work';
        }

        return 'city';
    }

    private static function unsplash(string $id, int $w, int $h): string
    {
        return "https://images.unsplash.com/photo-{$id}?w={$w}&h={$h}&fit=crop&q=70&auto=format";
    }

    /** URL determinística por semente — fachada, áreas comuns e avisos. */
    public static function image(string $seed, int $w = 960, int $h = 640): string
    {
        $ids = self::IMG[self::imgCategory($seed)];

        return self::unsplash($ids[self::imgHash('cd-' . $seed) % count($ids)], $w, $h);
    }

    /** Avatar quadrado determinístico por semente. */
    public static function avatar(string $seed, int $size = 120): string
    {
        $ids = self::IMG['people'];

        return self::unsplash($ids[self::imgHash('cd-av-' . $seed) % count($ids)], $size, $size);
    }

    /** Parâmetros financeiros e cadastrais do condomínio. */
    public static function condo(): array
    {
        return self::$cache['condo'] ??= ['name' => 'Residencial Alameda dos Ipês', 'cnpj' => '18.402.775/0001-06', 'address' => 'Rua das Acácias, 480 — Vila Mariana', 'city' => 'São Paulo, SP', 'reserveFundPercent' => 10, 'finePercent' => 2, 'monthlyInterestPercent' => 1, 'dueDay' => 10, 'managerId' => 1];
    }

    /** As 48 unidades — 2 blocos, frações ideais somando 1.000.000 ppm. */
    public static function units(): array
    {
        return self::$cache['units'] ??= [
            ['id' => 1, 'code' => 'A-101', 'block' => 'A', 'floor' => 1, 'kind' => 'apartamento', 'areaM2' => 88, 'fraction' => 0.020982, 'ownerId' => 1, 'residentIds' => [1], 'vehicles' => [], 'pets' => [['name' => 'Amora', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 2, 'code' => 'A-102', 'block' => 'A', 'floor' => 1, 'kind' => 'apartamento', 'areaM2' => 72, 'fraction' => 0.017167, 'ownerId' => 3, 'residentIds' => [3], 'vehicles' => [['plate' => 'UVA2T82', 'model' => 'VW Polo']], 'pets' => [], 'active' => true],
            ['id' => 3, 'code' => 'A-103', 'block' => 'A', 'floor' => 1, 'kind' => 'apartamento', 'areaM2' => 104, 'fraction' => 0.024797, 'ownerId' => 4, 'residentIds' => [4, 55], 'vehicles' => [['plate' => 'PEH1I91', 'model' => 'Chevrolet Onix']], 'pets' => [], 'active' => true],
            ['id' => 4, 'code' => 'A-201', 'block' => 'A', 'floor' => 2, 'kind' => 'apartamento', 'areaM2' => 88, 'fraction' => 0.020982, 'ownerId' => 5, 'residentIds' => [52], 'vehicles' => [['plate' => 'KNO0X00', 'model' => 'Honda Fit']], 'pets' => [['name' => 'Dolly', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 5, 'code' => 'A-202', 'block' => 'A', 'floor' => 2, 'kind' => 'apartamento', 'areaM2' => 72, 'fraction' => 0.017167, 'ownerId' => 6, 'residentIds' => [6], 'vehicles' => [], 'pets' => [['name' => 'Estopa', 'kind' => 'gato'], ['name' => 'Juca', 'kind' => 'passaro']], 'active' => true],
            ['id' => 6, 'code' => 'A-203', 'block' => 'A', 'floor' => 2, 'kind' => 'apartamento', 'areaM2' => 104, 'fraction' => 0.024797, 'ownerId' => 7, 'residentIds' => [7], 'vehicles' => [['plate' => 'AFC8B28', 'model' => 'Renault Kwid']], 'pets' => [], 'active' => true],
            ['id' => 7, 'code' => 'A-301', 'block' => 'A', 'floor' => 3, 'kind' => 'apartamento', 'areaM2' => 88, 'fraction' => 0.020982, 'ownerId' => 8, 'residentIds' => [8], 'vehicles' => [['plate' => 'VOJ7Q37', 'model' => 'Jeep Renegade']], 'pets' => [['name' => 'Gaia', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 8, 'code' => 'A-302', 'block' => 'A', 'floor' => 3, 'kind' => 'apartamento', 'areaM2' => 72, 'fraction' => 0.017167, 'ownerId' => 9, 'residentIds' => [9, 70], 'vehicles' => [['plate' => 'QXQ6F46', 'model' => 'Hyundai HB20']], 'pets' => [], 'active' => true],
            ['id' => 9, 'code' => 'A-303', 'block' => 'A', 'floor' => 3, 'kind' => 'apartamento', 'areaM2' => 104, 'fraction' => 0.024797, 'ownerId' => 10, 'residentIds' => [10], 'vehicles' => [], 'pets' => [], 'active' => true],
            ['id' => 10, 'code' => 'A-401', 'block' => 'A', 'floor' => 4, 'kind' => 'apartamento', 'areaM2' => 88, 'fraction' => 0.020982, 'ownerId' => 11, 'residentIds' => [11], 'vehicles' => [['plate' => 'GPE4J64', 'model' => 'Peugeot 208']], 'pets' => [['name' => 'Juca', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 11, 'code' => 'A-402', 'block' => 'A', 'floor' => 4, 'kind' => 'apartamento', 'areaM2' => 72, 'fraction' => 0.017167, 'ownerId' => 12, 'residentIds' => [59], 'vehicles' => [['plate' => 'BYL3Y73', 'model' => 'Fiat Argo']], 'pets' => [], 'active' => true],
            ['id' => 12, 'code' => 'A-403', 'block' => 'A', 'floor' => 4, 'kind' => 'apartamento', 'areaM2' => 104, 'fraction' => 0.024797, 'ownerId' => 13, 'residentIds' => [13], 'vehicles' => [['plate' => 'WHS2N82', 'model' => 'VW Polo']], 'pets' => [], 'active' => true],
            ['id' => 13, 'code' => 'A-501', 'block' => 'A', 'floor' => 5, 'kind' => 'apartamento', 'areaM2' => 88, 'fraction' => 0.020982, 'ownerId' => 14, 'residentIds' => [14, 63], 'vehicles' => [], 'pets' => [['name' => 'Amora', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 14, 'code' => 'A-502', 'block' => 'A', 'floor' => 5, 'kind' => 'apartamento', 'areaM2' => 72, 'fraction' => 0.017167, 'ownerId' => 15, 'residentIds' => [15], 'vehicles' => [['plate' => 'MZG0R00', 'model' => 'Honda Fit']], 'pets' => [['name' => 'Bidu', 'kind' => 'gato'], ['name' => 'Gaia', 'kind' => 'passaro']], 'active' => true],
            ['id' => 15, 'code' => 'A-503', 'block' => 'A', 'floor' => 5, 'kind' => 'apartamento', 'areaM2' => 104, 'fraction' => 0.024797, 'ownerId' => 16, 'residentIds' => [16], 'vehicles' => [['plate' => 'HIN9G19', 'model' => 'Toyota Corolla']], 'pets' => [], 'active' => true],
            ['id' => 16, 'code' => 'A-601', 'block' => 'A', 'floor' => 6, 'kind' => 'apartamento', 'areaM2' => 88, 'fraction' => 0.020982, 'ownerId' => 17, 'residentIds' => [17], 'vehicles' => [['plate' => 'CRU8V28', 'model' => 'Renault Kwid']], 'pets' => [['name' => 'Dolly', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 17, 'code' => 'A-602', 'block' => 'A', 'floor' => 6, 'kind' => 'apartamento', 'areaM2' => 72, 'fraction' => 0.017167, 'ownerId' => 18, 'residentIds' => [18], 'vehicles' => [], 'pets' => [], 'active' => true],
            ['id' => 18, 'code' => 'A-603', 'block' => 'A', 'floor' => 6, 'kind' => 'apartamento', 'areaM2' => 104, 'fraction' => 0.024797, 'ownerId' => 19, 'residentIds' => [66], 'vehicles' => [['plate' => 'SJI6Z46', 'model' => 'Hyundai HB20']], 'pets' => [], 'active' => true],
            ['id' => 19, 'code' => 'A-701', 'block' => 'A', 'floor' => 7, 'kind' => 'apartamento', 'areaM2' => 88, 'fraction' => 0.020982, 'ownerId' => 20, 'residentIds' => [20], 'vehicles' => [['plate' => 'NSP5O55', 'model' => 'Nissan Kicks']], 'pets' => [['name' => 'Gaia', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 20, 'code' => 'A-702', 'block' => 'A', 'floor' => 7, 'kind' => 'apartamento', 'areaM2' => 72, 'fraction' => 0.017167, 'ownerId' => 21, 'residentIds' => [21], 'vehicles' => [['plate' => 'IBW4D64', 'model' => 'Peugeot 208']], 'pets' => [], 'active' => true],
            ['id' => 21, 'code' => 'A-703', 'block' => 'A', 'floor' => 7, 'kind' => 'apartamento', 'areaM2' => 104, 'fraction' => 0.024797, 'ownerId' => 22, 'residentIds' => [22], 'vehicles' => [], 'pets' => [], 'active' => true],
            ['id' => 22, 'code' => 'A-801', 'block' => 'A', 'floor' => 8, 'kind' => 'cobertura', 'areaM2' => 148, 'fraction' => 0.035289, 'ownerId' => 23, 'residentIds' => [23], 'vehicles' => [['plate' => 'YTK2H82', 'model' => 'VW Polo'], ['plate' => 'FWV5M55', 'model' => 'Chevrolet Onix']], 'pets' => [['name' => 'Juca', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 23, 'code' => 'A-802', 'block' => 'A', 'floor' => 8, 'kind' => 'cobertura', 'areaM2' => 132, 'fraction' => 0.031474, 'ownerId' => 24, 'residentIds' => [24, 49], 'vehicles' => [['plate' => 'TCR1W91', 'model' => 'Chevrolet Onix'], ['plate' => 'AFC4B64', 'model' => 'Honda Fit']], 'pets' => [['name' => 'Kiara', 'kind' => 'gato'], ['name' => 'Dolly', 'kind' => 'passaro']], 'active' => true],
            ['id' => 24, 'code' => 'A-803', 'block' => 'A', 'floor' => 8, 'kind' => 'cobertura', 'areaM2' => 176, 'fraction' => 0.041969, 'ownerId' => 25, 'residentIds' => [25], 'vehicles' => [['plate' => 'OLY0L00', 'model' => 'Honda Fit'], ['plate' => 'VOJ3Q73', 'model' => 'Toyota Corolla']], 'pets' => [], 'active' => true],
            ['id' => 25, 'code' => 'B-001', 'block' => 'B', 'floor' => 0, 'kind' => 'loja', 'areaM2' => 54, 'fraction' => 0.012876, 'ownerId' => 26, 'residentIds' => [51], 'vehicles' => [], 'pets' => [], 'active' => true],
            ['id' => 26, 'code' => 'B-002', 'block' => 'B', 'floor' => 0, 'kind' => 'loja', 'areaM2' => 46, 'fraction' => 0.010968, 'ownerId' => 27, 'residentIds' => [27], 'vehicles' => [['plate' => 'EDM8P28', 'model' => 'Renault Kwid']], 'pets' => [], 'active' => true],
            ['id' => 27, 'code' => 'B-003', 'block' => 'B', 'floor' => 0, 'kind' => 'garagem', 'areaM2' => 26, 'fraction' => 0.006199, 'ownerId' => 28, 'residentIds' => [28], 'vehicles' => [], 'pets' => [], 'active' => true],
            ['id' => 28, 'code' => 'B-101', 'block' => 'B', 'floor' => 1, 'kind' => 'apartamento', 'areaM2' => 68, 'fraction' => 0.016214, 'ownerId' => 29, 'residentIds' => [29, 64], 'vehicles' => [['plate' => 'UVA6T46', 'model' => 'Hyundai HB20']], 'pets' => [['name' => 'Dolly', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 29, 'code' => 'B-102', 'block' => 'B', 'floor' => 1, 'kind' => 'apartamento', 'areaM2' => 95, 'fraction' => 0.022651, 'ownerId' => 30, 'residentIds' => [30], 'vehicles' => [], 'pets' => [], 'active' => true],
            ['id' => 30, 'code' => 'B-103', 'block' => 'B', 'floor' => 1, 'kind' => 'apartamento', 'areaM2' => 61, 'fraction' => 0.014545, 'ownerId' => 31, 'residentIds' => [31], 'vehicles' => [['plate' => 'KNO4X64', 'model' => 'Peugeot 208']], 'pets' => [], 'active' => true],
            ['id' => 31, 'code' => 'B-201', 'block' => 'B', 'floor' => 2, 'kind' => 'apartamento', 'areaM2' => 68, 'fraction' => 0.016214, 'ownerId' => 32, 'residentIds' => [32], 'vehicles' => [['plate' => 'FWV3M73', 'model' => 'Fiat Argo']], 'pets' => [['name' => 'Gaia', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 32, 'code' => 'B-202', 'block' => 'B', 'floor' => 2, 'kind' => 'apartamento', 'areaM2' => 95, 'fraction' => 0.022651, 'ownerId' => 33, 'residentIds' => [58], 'vehicles' => [['plate' => 'AFC2B82', 'model' => 'VW Polo']], 'pets' => [['name' => 'Hulk', 'kind' => 'gato'], ['name' => 'Amora', 'kind' => 'passaro']], 'active' => true],
            ['id' => 33, 'code' => 'B-203', 'block' => 'B', 'floor' => 2, 'kind' => 'apartamento', 'areaM2' => 61, 'fraction' => 0.014545, 'ownerId' => 34, 'residentIds' => [34, 57], 'vehicles' => [], 'pets' => [], 'active' => true],
            ['id' => 34, 'code' => 'B-301', 'block' => 'B', 'floor' => 3, 'kind' => 'apartamento', 'areaM2' => 68, 'fraction' => 0.016214, 'ownerId' => 35, 'residentIds' => [35], 'vehicles' => [['plate' => 'QXQ0F00', 'model' => 'Honda Fit']], 'pets' => [['name' => 'Juca', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 35, 'code' => 'B-302', 'block' => 'B', 'floor' => 3, 'kind' => 'apartamento', 'areaM2' => 95, 'fraction' => 0.022651, 'ownerId' => 36, 'residentIds' => [36], 'vehicles' => [['plate' => 'LGX9U19', 'model' => 'Toyota Corolla']], 'pets' => [], 'active' => true],
            ['id' => 36, 'code' => 'B-303', 'block' => 'B', 'floor' => 3, 'kind' => 'apartamento', 'areaM2' => 61, 'fraction' => 0.014545, 'ownerId' => 37, 'residentIds' => [37], 'vehicles' => [['plate' => 'GPE8J28', 'model' => 'Renault Kwid']], 'pets' => [], 'active' => true],
            ['id' => 37, 'code' => 'B-401', 'block' => 'B', 'floor' => 4, 'kind' => 'apartamento', 'areaM2' => 68, 'fraction' => 0.016214, 'ownerId' => 38, 'residentIds' => [38], 'vehicles' => [], 'pets' => [['name' => 'Amora', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 38, 'code' => 'B-402', 'block' => 'B', 'floor' => 4, 'kind' => 'apartamento', 'areaM2' => 95, 'fraction' => 0.022651, 'ownerId' => 39, 'residentIds' => [39, 50], 'vehicles' => [['plate' => 'WHS6N46', 'model' => 'Hyundai HB20']], 'pets' => [], 'active' => true],
            ['id' => 39, 'code' => 'B-403', 'block' => 'B', 'floor' => 4, 'kind' => 'apartamento', 'areaM2' => 61, 'fraction' => 0.014545, 'ownerId' => 40, 'residentIds' => [65], 'vehicles' => [['plate' => 'RQZ5C55', 'model' => 'Nissan Kicks']], 'pets' => [], 'active' => true],
            ['id' => 40, 'code' => 'B-501', 'block' => 'B', 'floor' => 5, 'kind' => 'apartamento', 'areaM2' => 68, 'fraction' => 0.016214, 'ownerId' => 41, 'residentIds' => [41], 'vehicles' => [['plate' => 'MZG4R64', 'model' => 'Peugeot 208']], 'pets' => [['name' => 'Dolly', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 41, 'code' => 'B-502', 'block' => 'B', 'floor' => 5, 'kind' => 'apartamento', 'areaM2' => 95, 'fraction' => 0.022651, 'ownerId' => 42, 'residentIds' => [42], 'vehicles' => [], 'pets' => [['name' => 'Estopa', 'kind' => 'gato'], ['name' => 'Juca', 'kind' => 'passaro']], 'active' => true],
            ['id' => 42, 'code' => 'B-503', 'block' => 'B', 'floor' => 5, 'kind' => 'apartamento', 'areaM2' => 61, 'fraction' => 0.014545, 'ownerId' => 43, 'residentIds' => [43], 'vehicles' => [['plate' => 'CRU2V82', 'model' => 'VW Polo']], 'pets' => [], 'active' => true],
            ['id' => 43, 'code' => 'B-601', 'block' => 'B', 'floor' => 6, 'kind' => 'apartamento', 'areaM2' => 68, 'fraction' => 0.016214, 'ownerId' => 44, 'residentIds' => [44, 65], 'vehicles' => [['plate' => 'XAB1K91', 'model' => 'Chevrolet Onix']], 'pets' => [['name' => 'Gaia', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 44, 'code' => 'B-602', 'block' => 'B', 'floor' => 6, 'kind' => 'apartamento', 'areaM2' => 95, 'fraction' => 0.022651, 'ownerId' => 45, 'residentIds' => [45], 'vehicles' => [['plate' => 'SJI0Z00', 'model' => 'Honda Fit']], 'pets' => [], 'active' => true],
            ['id' => 45, 'code' => 'B-603', 'block' => 'B', 'floor' => 6, 'kind' => 'apartamento', 'areaM2' => 61, 'fraction' => 0.014545, 'ownerId' => 46, 'residentIds' => [46], 'vehicles' => [], 'pets' => [], 'active' => true],
            ['id' => 46, 'code' => 'B-701', 'block' => 'B', 'floor' => 7, 'kind' => 'cobertura', 'areaM2' => 138, 'fraction' => 0.032904, 'ownerId' => 47, 'residentIds' => [50], 'vehicles' => [['plate' => 'IBW8D28', 'model' => 'Renault Kwid'], ['plate' => 'PEH1I91', 'model' => 'Jeep Renegade']], 'pets' => [['name' => 'Juca', 'kind' => 'cachorro']], 'active' => true],
            ['id' => 47, 'code' => 'B-702', 'block' => 'B', 'floor' => 7, 'kind' => 'cobertura', 'areaM2' => 122, 'fraction' => 0.029089, 'ownerId' => 48, 'residentIds' => [48], 'vehicles' => [['plate' => 'DKD7S37', 'model' => 'Jeep Renegade'], ['plate' => 'KNO0X00', 'model' => 'Hyundai HB20']], 'pets' => [], 'active' => true],
            ['id' => 48, 'code' => 'B-703', 'block' => 'B', 'floor' => 7, 'kind' => 'cobertura', 'areaM2' => 160, 'fraction' => 0.03815, 'ownerId' => 6, 'residentIds' => [6, 58], 'vehicles' => [['plate' => 'YTK6H46', 'model' => 'Hyundai HB20'], ['plate' => 'FWV9M19', 'model' => 'Nissan Kicks']], 'pets' => [], 'active' => true],
        ];
    }

    /** As 70 pessoas: síndico, zelador, conselho, proprietários e moradores. */
    public static function people(): array
    {
        return self::$cache['people'] ??= [
            ['id' => 1, 'name' => 'Marcos Aurélio Ribeiro', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'sindico@portaria.com', 'phone' => '(11) 93719-1977', 'role' => 'sindico'],
            ['id' => 2, 'name' => 'Sebastião Lopes', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'sebastiao.lopes@exemplo.com.br', 'phone' => '(11) 97438-2954', 'role' => 'zelador'],
            ['id' => 3, 'name' => 'Cláudia Mendonça', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'claudia.mendonca@exemplo.com.br', 'phone' => '(11) 91158-3931', 'role' => 'conselho'],
            ['id' => 4, 'name' => 'Otávio Bastos', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'otavio.bastos@exemplo.com.br', 'phone' => '(11) 94877-4908', 'role' => 'conselho'],
            ['id' => 5, 'name' => 'Rosana Pimentel', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'rosana.pimentel@exemplo.com.br', 'phone' => '(11) 98596-5885', 'role' => 'conselho'],
            ['id' => 6, 'name' => 'Ana Paula Figueiredo', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'ana.paula@exemplo.com.br', 'phone' => '(11) 92316-6862', 'role' => 'proprietario'],
            ['id' => 7, 'name' => 'Bruno Tavares', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'bruno.tavares@exemplo.com.br', 'phone' => '(11) 96035-7839', 'role' => 'proprietario'],
            ['id' => 8, 'name' => 'Camila Rezende', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'camila.rezende@exemplo.com.br', 'phone' => '(11) 99754-8816', 'role' => 'proprietario'],
            ['id' => 9, 'name' => 'Daniel Moreira', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'daniel.moreira@exemplo.com.br', 'phone' => '(11) 93474-9793', 'role' => 'proprietario'],
            ['id' => 10, 'name' => 'Eduarda Campos', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'eduarda.campos@exemplo.com.br', 'phone' => '(11) 97193-1771', 'role' => 'proprietario'],
            ['id' => 11, 'name' => 'Fábio Nogueira', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'fabio.nogueira@exemplo.com.br', 'phone' => '(11) 90913-2748', 'role' => 'proprietario'],
            ['id' => 12, 'name' => 'Gabriela Assunção', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'gabriela.assuncao@exemplo.com.br', 'phone' => '(11) 94632-3725', 'role' => 'proprietario'],
            ['id' => 13, 'name' => 'Henrique Barros', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'henrique.barros@exemplo.com.br', 'phone' => '(11) 98351-4702', 'role' => 'proprietario'],
            ['id' => 14, 'name' => 'Isabela Corrêa', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'isabela.correa@exemplo.com.br', 'phone' => '(11) 92071-5679', 'role' => 'proprietario'],
            ['id' => 15, 'name' => 'João Vitor Peixoto', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'joao.vitor@exemplo.com.br', 'phone' => '(11) 95790-6656', 'role' => 'proprietario'],
            ['id' => 16, 'name' => 'Karina Duarte', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'karina.duarte@exemplo.com.br', 'phone' => '(11) 99509-7633', 'role' => 'proprietario'],
            ['id' => 17, 'name' => 'Leandro Vasconcelos', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'leandro.vasconcelos@exemplo.com.br', 'phone' => '(11) 93229-8610', 'role' => 'proprietario'],
            ['id' => 18, 'name' => 'Mariana Coelho', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'mariana.coelho@exemplo.com.br', 'phone' => '(11) 96948-9587', 'role' => 'proprietario'],
            ['id' => 19, 'name' => 'Nelson Aragão', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'nelson.aragao@exemplo.com.br', 'phone' => '(11) 90668-1565', 'role' => 'proprietario'],
            ['id' => 20, 'name' => 'Olívia Ferrari', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'olivia.ferrari@exemplo.com.br', 'phone' => '(11) 94387-2542', 'role' => 'proprietario'],
            ['id' => 21, 'name' => 'Paulo Sérgio Antunes', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'paulo.sergio@exemplo.com.br', 'phone' => '(11) 98106-3519', 'role' => 'proprietario'],
            ['id' => 22, 'name' => 'Queila Monteiro', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'queila.monteiro@exemplo.com.br', 'phone' => '(11) 91826-4496', 'role' => 'proprietario'],
            ['id' => 23, 'name' => 'Rafael Siqueira', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'rafael.siqueira@exemplo.com.br', 'phone' => '(11) 95545-5473', 'role' => 'proprietario'],
            ['id' => 24, 'name' => 'Simone Andrade', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'simone.andrade@exemplo.com.br', 'phone' => '(11) 99264-6450', 'role' => 'proprietario'],
            ['id' => 25, 'name' => 'Thiago Vilela', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'thiago.vilela@exemplo.com.br', 'phone' => '(11) 92984-7427', 'role' => 'proprietario'],
            ['id' => 26, 'name' => 'Úrsula Braga', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'ursula.braga@exemplo.com.br', 'phone' => '(11) 96703-8404', 'role' => 'proprietario'],
            ['id' => 27, 'name' => 'Vinícius Mota', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'vinicius.mota@exemplo.com.br', 'phone' => '(11) 90423-9381', 'role' => 'proprietario'],
            ['id' => 28, 'name' => 'Wagner Escobar', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'wagner.escobar@exemplo.com.br', 'phone' => '(11) 94142-1359', 'role' => 'proprietario'],
            ['id' => 29, 'name' => 'Yasmin Portela', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'yasmin.portela@exemplo.com.br', 'phone' => '(11) 97861-2336', 'role' => 'proprietario'],
            ['id' => 30, 'name' => 'Zilda Carvalho', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'zilda.carvalho@exemplo.com.br', 'phone' => '(11) 91581-3313', 'role' => 'proprietario'],
            ['id' => 31, 'name' => 'Adriana Bittencourt', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'adriana.bittencourt@exemplo.com.br', 'phone' => '(11) 95300-4290', 'role' => 'proprietario'],
            ['id' => 32, 'name' => 'Bernardo Quaresma', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'bernardo.quaresma@exemplo.com.br', 'phone' => '(11) 99019-5267', 'role' => 'proprietario'],
            ['id' => 33, 'name' => 'Carolina Serpa', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'carolina.serpa@exemplo.com.br', 'phone' => '(11) 92739-6244', 'role' => 'proprietario'],
            ['id' => 34, 'name' => 'Diego Lacerda', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'diego.lacerda@exemplo.com.br', 'phone' => '(11) 96458-7221', 'role' => 'proprietario'],
            ['id' => 35, 'name' => 'Elisa Fontoura', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'elisa.fontoura@exemplo.com.br', 'phone' => '(11) 90178-8198', 'role' => 'proprietario'],
            ['id' => 36, 'name' => 'Felipe Rangel', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'felipe.rangel@exemplo.com.br', 'phone' => '(11) 93897-9175', 'role' => 'proprietario'],
            ['id' => 37, 'name' => 'Giovana Teixeira', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'giovana.teixeira@exemplo.com.br', 'phone' => '(11) 97616-1153', 'role' => 'proprietario'],
            ['id' => 38, 'name' => 'Hugo Salgado', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'hugo.salgado@exemplo.com.br', 'phone' => '(11) 91336-2130', 'role' => 'proprietario'],
            ['id' => 39, 'name' => 'Ivana Rocha', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'ivana.rocha@exemplo.com.br', 'phone' => '(11) 95055-3107', 'role' => 'proprietario'],
            ['id' => 40, 'name' => 'Júlio César Prado', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'julio.cesar@exemplo.com.br', 'phone' => '(11) 98774-4084', 'role' => 'proprietario'],
            ['id' => 41, 'name' => 'Larissa Amorim', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'larissa.amorim@exemplo.com.br', 'phone' => '(11) 92494-5061', 'role' => 'proprietario'],
            ['id' => 42, 'name' => 'Marcelo Guimarães', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'marcelo.guimaraes@exemplo.com.br', 'phone' => '(11) 96213-6038', 'role' => 'proprietario'],
            ['id' => 43, 'name' => 'Natália Bonfim', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'natalia.bonfim@exemplo.com.br', 'phone' => '(11) 99932-7015', 'role' => 'proprietario'],
            ['id' => 44, 'name' => 'Orlando Meireles', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'orlando.meireles@exemplo.com.br', 'phone' => '(11) 93652-7992', 'role' => 'proprietario'],
            ['id' => 45, 'name' => 'Patrícia Vasques', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'patricia.vasques@exemplo.com.br', 'phone' => '(11) 97371-8969', 'role' => 'proprietario'],
            ['id' => 46, 'name' => 'Ricardo Sampaio', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'ricardo.sampaio@exemplo.com.br', 'phone' => '(11) 91091-9946', 'role' => 'proprietario'],
            ['id' => 47, 'name' => 'Sônia Machado', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'sonia.machado@exemplo.com.br', 'phone' => '(11) 94810-1924', 'role' => 'proprietario'],
            ['id' => 48, 'name' => 'Tadeu Albuquerque', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'tadeu.albuquerque@exemplo.com.br', 'phone' => '(11) 98529-2901', 'role' => 'proprietario'],
            ['id' => 49, 'name' => 'Alice Ramalho', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'alice.ramalho@exemplo.com.br', 'phone' => '(11) 92249-3878', 'role' => 'morador'],
            ['id' => 50, 'name' => 'Bruna Cavalcanti', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'bruna.cavalcanti@exemplo.com.br', 'phone' => '(11) 95968-4855', 'role' => 'morador'],
            ['id' => 51, 'name' => 'Caio Belmonte', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'caio.belmonte@exemplo.com.br', 'phone' => '(11) 99687-5832', 'role' => 'morador'],
            ['id' => 52, 'name' => 'Débora Pinheiro', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'debora.pinheiro@exemplo.com.br', 'phone' => '(11) 93407-6809', 'role' => 'morador'],
            ['id' => 53, 'name' => 'Emerson Fialho', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'emerson.fialho@exemplo.com.br', 'phone' => '(11) 97126-7786', 'role' => 'morador'],
            ['id' => 54, 'name' => 'Flávia Trindade', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'flavia.trindade@exemplo.com.br', 'phone' => '(11) 90846-8763', 'role' => 'morador'],
            ['id' => 55, 'name' => 'Gustavo Menezes', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'gustavo.menezes@exemplo.com.br', 'phone' => '(11) 94565-9740', 'role' => 'morador'],
            ['id' => 56, 'name' => 'Helena Vidigal', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'helena.vidigal@exemplo.com.br', 'phone' => '(11) 98284-1718', 'role' => 'morador'],
            ['id' => 57, 'name' => 'Igor Palhares', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'igor.palhares@exemplo.com.br', 'phone' => '(11) 92004-2695', 'role' => 'morador'],
            ['id' => 58, 'name' => 'Joana Vilaça', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'joana.vilaca@exemplo.com.br', 'phone' => '(11) 95723-3672', 'role' => 'morador'],
            ['id' => 59, 'name' => 'Kléber Estrela', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'kleber.estrela@exemplo.com.br', 'phone' => '(11) 99442-4649', 'role' => 'morador'],
            ['id' => 60, 'name' => 'Luana Perdigão', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'luana.perdigao@exemplo.com.br', 'phone' => '(11) 93162-5626', 'role' => 'morador'],
            ['id' => 61, 'name' => 'Murilo Caetano', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'murilo.caetano@exemplo.com.br', 'phone' => '(11) 96881-6603', 'role' => 'morador'],
            ['id' => 62, 'name' => 'Nádia Sobral', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'nadia.sobral@exemplo.com.br', 'phone' => '(11) 90601-7580', 'role' => 'morador'],
            ['id' => 63, 'name' => 'Otávio Franco', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'otavio.franco@exemplo.com.br', 'phone' => '(11) 94320-8557', 'role' => 'morador'],
            ['id' => 64, 'name' => 'Priscila Nogueira', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'priscila.nogueira@exemplo.com.br', 'phone' => '(11) 98039-9534', 'role' => 'morador'],
            ['id' => 65, 'name' => 'Renan Bezerra', 'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'renan.bezerra@exemplo.com.br', 'phone' => '(11) 91759-1512', 'role' => 'morador'],
            ['id' => 66, 'name' => 'Sabrina Toledo', 'avatar' => 'https://images.unsplash.com/photo-1633332755192-727a05c4013d?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'sabrina.toledo@exemplo.com.br', 'phone' => '(11) 95478-2489', 'role' => 'morador'],
            ['id' => 67, 'name' => 'Tomás Vergara', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'tomas.vergara@exemplo.com.br', 'phone' => '(11) 99197-3466', 'role' => 'morador'],
            ['id' => 68, 'name' => 'Verônica Lousada', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'veronica.lousada@exemplo.com.br', 'phone' => '(11) 92917-4443', 'role' => 'morador'],
            ['id' => 69, 'name' => 'Wesley Andrade', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'wesley.andrade@exemplo.com.br', 'phone' => '(11) 96636-5420', 'role' => 'morador'],
            ['id' => 70, 'name' => 'Yara Bicalho', 'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop&q=70&auto=format', 'email' => 'yara.bicalho@exemplo.com.br', 'phone' => '(11) 90356-6397', 'role' => 'morador'],
        ];
    }

    /** As 5 áreas comuns, com regra de uso, taxa e horário de funcionamento. */
    public static function areas(): array
    {
        return self::$cache['areas'] ??= [
            ['id' => 1, 'slug' => 'salao', 'name' => 'Salão de festas', 'capacity' => 60, 'feeAmount' => 180, 'rules' => ['cleaning', 'noise22', 'deposit', 'noSmoking'], 'minHours' => 4, 'maxPerMonth' => 1, 'seeds' => ['salao-festas', 'salao-mesa', 'salao-varanda'], 'openHour' => 10, 'closeHour' => 23],
            ['id' => 2, 'slug' => 'churrasqueira', 'name' => 'Churrasqueira', 'capacity' => 20, 'feeAmount' => 90, 'rules' => ['cleaning', 'ownCharcoal', 'noise22'], 'minHours' => 3, 'maxPerMonth' => 2, 'seeds' => ['churrasqueira', 'churrasqueira-varanda'], 'openHour' => 10, 'closeHour' => 22],
            ['id' => 3, 'slug' => 'quadra', 'name' => 'Quadra poliesportiva', 'capacity' => 16, 'feeAmount' => 0, 'rules' => ['sportShoes', 'noise22', 'kidsSupervised'], 'minHours' => 1, 'maxPerMonth' => 6, 'seeds' => ['quadra-esportes', 'quadra-noite'], 'openHour' => 7, 'closeHour' => 22],
            ['id' => 4, 'slug' => 'piscina', 'name' => 'Piscina', 'capacity' => 30, 'feeAmount' => 0, 'rules' => ['medicalCert', 'kidsSupervised', 'noGlass', 'shower'], 'minHours' => 2, 'maxPerMonth' => 8, 'seeds' => ['piscina', 'piscina-deck'], 'openHour' => 8, 'closeHour' => 21],
            ['id' => 5, 'slug' => 'coworking', 'name' => 'Coworking', 'capacity' => 12, 'feeAmount' => 0, 'rules' => ['silence', 'noFood', 'bookAhead'], 'minHours' => 1, 'maxPerMonth' => 10, 'seeds' => ['coworking-sala', 'coworking-mesa', 'coworking-reuniao'], 'openHour' => 7, 'closeHour' => 22],
        ];
    }

    /** As 144 cotas (48 unidades x 3 competências) — rateio pela fração ideal. */
    public static function dues(): array
    {
        if (array_key_exists('dues', self::$cache)) {
            return self::$cache['dues'];
        }
        $comp = self::competences();

        return self::$cache['dues'] = [
            ['id' => 1, 'unitId' => 1, 'competence' => $comp[0], 'ordinary' => 1326.43, 'reserveFund' => 132.64, 'extras' => [['label' => 'gas', 'amount' => 52.78]], 'total' => 1511.85, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-81, 12, 0, 0), 'interest' => 0],
            ['id' => 2, 'unitId' => 2, 'competence' => $comp[0], 'ordinary' => 1085.25, 'reserveFund' => 108.53, 'extras' => [['label' => 'gas', 'amount' => 64.78]], 'total' => 1258.56, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-81, 12, 0, 0), 'interest' => 0],
            ['id' => 3, 'unitId' => 3, 'competence' => $comp[0], 'ordinary' => 1567.6, 'reserveFund' => 156.76, 'extras' => [['label' => 'gas', 'amount' => 36.71]], 'total' => 1761.07, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-84, 12, 0, 0), 'interest' => 0],
            ['id' => 4, 'unitId' => 4, 'competence' => $comp[0], 'ordinary' => 1326.43, 'reserveFund' => 132.64, 'extras' => [['label' => 'gas', 'amount' => 52.5]], 'total' => 1511.57, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-82, 12, 0, 0), 'interest' => 0],
            ['id' => 5, 'unitId' => 5, 'competence' => $comp[0], 'ordinary' => 1085.25, 'reserveFund' => 108.53, 'extras' => [['label' => 'gas', 'amount' => 117.65]], 'total' => 1311.43, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-79, 12, 0, 0), 'interest' => 0],
            ['id' => 6, 'unitId' => 6, 'competence' => $comp[0], 'ordinary' => 1567.6, 'reserveFund' => 156.76, 'extras' => [['label' => 'gas', 'amount' => 52.57]], 'total' => 1776.93, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-84, 12, 0, 0), 'interest' => 0],
            ['id' => 7, 'unitId' => 7, 'competence' => $comp[0], 'ordinary' => 1326.43, 'reserveFund' => 132.64, 'extras' => [['label' => 'gas', 'amount' => 52.15]], 'total' => 1511.22, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-81, 12, 0, 0), 'interest' => 0],
            ['id' => 8, 'unitId' => 8, 'competence' => $comp[0], 'ordinary' => 1085.25, 'reserveFund' => 108.53, 'extras' => [['label' => 'gas', 'amount' => 119.37]], 'total' => 1313.15, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-79, 12, 0, 0), 'interest' => 0],
            ['id' => 9, 'unitId' => 9, 'competence' => $comp[0], 'ordinary' => 1567.6, 'reserveFund' => 156.76, 'extras' => [['label' => 'gas', 'amount' => 83.9]], 'total' => 1808.26, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-71, 12, 0, 0), 'interest' => 40.99],
            ['id' => 10, 'unitId' => 10, 'competence' => $comp[0], 'ordinary' => 1326.43, 'reserveFund' => 132.64, 'extras' => [['label' => 'gas', 'amount' => 67.59]], 'total' => 1526.66, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-79, 12, 0, 0), 'interest' => 0],
            ['id' => 11, 'unitId' => 11, 'competence' => $comp[0], 'ordinary' => 1085.25, 'reserveFund' => 108.53, 'extras' => [['label' => 'gas', 'amount' => 86]], 'total' => 1279.78, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-82, 12, 0, 0), 'interest' => 0],
            ['id' => 12, 'unitId' => 12, 'competence' => $comp[0], 'ordinary' => 1567.6, 'reserveFund' => 156.76, 'extras' => [['label' => 'gas', 'amount' => 62.58]], 'total' => 1786.94, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-83, 12, 0, 0), 'interest' => 0],
            ['id' => 13, 'unitId' => 13, 'competence' => $comp[0], 'ordinary' => 1326.43, 'reserveFund' => 132.64, 'extras' => [['label' => 'gas', 'amount' => 79.49]], 'total' => 1538.56, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-81, 12, 0, 0), 'interest' => 0],
            ['id' => 14, 'unitId' => 14, 'competence' => $comp[0], 'ordinary' => 1085.25, 'reserveFund' => 108.53, 'extras' => [['label' => 'gas', 'amount' => 53.05]], 'total' => 1246.83, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-81, 12, 0, 0), 'interest' => 0],
            ['id' => 15, 'unitId' => 15, 'competence' => $comp[0], 'ordinary' => 1567.6, 'reserveFund' => 156.76, 'extras' => [['label' => 'gas', 'amount' => 76.66]], 'total' => 1801.02, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-84, 12, 0, 0), 'interest' => 0],
            ['id' => 16, 'unitId' => 16, 'competence' => $comp[0], 'ordinary' => 1326.43, 'reserveFund' => 132.64, 'extras' => [['label' => 'gas', 'amount' => 29.17]], 'total' => 1488.24, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-86, 12, 0, 0), 'interest' => 0],
            ['id' => 17, 'unitId' => 17, 'competence' => $comp[0], 'ordinary' => 1085.25, 'reserveFund' => 108.53, 'extras' => [['label' => 'gas', 'amount' => 42.2]], 'total' => 1235.98, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-85, 12, 0, 0), 'interest' => 0],
            ['id' => 18, 'unitId' => 18, 'competence' => $comp[0], 'ordinary' => 1567.6, 'reserveFund' => 156.76, 'extras' => [['label' => 'gas', 'amount' => 116.88]], 'total' => 1841.24, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-74, 12, 0, 0), 'interest' => 39.89],
            ['id' => 19, 'unitId' => 19, 'competence' => $comp[0], 'ordinary' => 1326.43, 'reserveFund' => 132.64, 'extras' => [['label' => 'gas', 'amount' => 36.5]], 'total' => 1495.57, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-85, 12, 0, 0), 'interest' => 0],
            ['id' => 20, 'unitId' => 20, 'competence' => $comp[0], 'ordinary' => 1085.25, 'reserveFund' => 108.53, 'extras' => [['label' => 'gas', 'amount' => 113.8]], 'total' => 1307.58, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-86, 12, 0, 0), 'interest' => 0],
            ['id' => 21, 'unitId' => 21, 'competence' => $comp[0], 'ordinary' => 1567.6, 'reserveFund' => 156.76, 'extras' => [['label' => 'gas', 'amount' => 115.41]], 'total' => 1839.77, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-84, 12, 0, 0), 'interest' => 0],
            ['id' => 22, 'unitId' => 22, 'competence' => $comp[0], 'ordinary' => 2230.88, 'reserveFund' => 223.09, 'extras' => [['label' => 'gas', 'amount' => 56.74]], 'total' => 2510.71, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-82, 12, 0, 0), 'interest' => 0],
            ['id' => 23, 'unitId' => 23, 'competence' => $comp[0], 'ordinary' => 1989.7, 'reserveFund' => 198.97, 'extras' => [['label' => 'gas', 'amount' => 68.01]], 'total' => 2256.68, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-86, 12, 0, 0), 'interest' => 0],
            ['id' => 24, 'unitId' => 24, 'competence' => $comp[0], 'ordinary' => 2653.15, 'reserveFund' => 265.32, 'extras' => [['label' => 'gas', 'amount' => 108.61]], 'total' => 3027.08, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-80, 12, 0, 0), 'interest' => 0],
            ['id' => 25, 'unitId' => 25, 'competence' => $comp[0], 'ordinary' => 813.99, 'reserveFund' => 81.4, 'extras' => [['label' => 'gas', 'amount' => 34.23]], 'total' => 929.62, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-65, 12, 0, 0), 'interest' => 22.93],
            ['id' => 26, 'unitId' => 26, 'competence' => $comp[0], 'ordinary' => 693.37, 'reserveFund' => 69.34, 'extras' => [['label' => 'gas', 'amount' => 57.18]], 'total' => 819.89, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-82, 12, 0, 0), 'interest' => 0],
            ['id' => 27, 'unitId' => 27, 'competence' => $comp[0], 'ordinary' => 391.88, 'reserveFund' => 39.19, 'extras' => [['label' => 'gas', 'amount' => 43.92]], 'total' => 474.99, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-80, 12, 0, 0), 'interest' => 0],
            ['id' => 28, 'unitId' => 28, 'competence' => $comp[0], 'ordinary' => 1025.01, 'reserveFund' => 102.5, 'extras' => [['label' => 'gas', 'amount' => 103.24]], 'total' => 1230.75, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-81, 12, 0, 0), 'interest' => 0],
            ['id' => 29, 'unitId' => 29, 'competence' => $comp[0], 'ordinary' => 1431.94, 'reserveFund' => 143.19, 'extras' => [['label' => 'gas', 'amount' => 111.85]], 'total' => 1686.98, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-82, 12, 0, 0), 'interest' => 0],
            ['id' => 30, 'unitId' => 30, 'competence' => $comp[0], 'ordinary' => 919.5, 'reserveFund' => 91.95, 'extras' => [['label' => 'gas', 'amount' => 107.86]], 'total' => 1119.31, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-86, 12, 0, 0), 'interest' => 0],
            ['id' => 31, 'unitId' => 31, 'competence' => $comp[0], 'ordinary' => 1025.01, 'reserveFund' => 102.5, 'extras' => [['label' => 'gas', 'amount' => 40.91]], 'total' => 1168.42, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-85, 12, 0, 0), 'interest' => 0],
            ['id' => 32, 'unitId' => 32, 'competence' => $comp[0], 'ordinary' => 1431.94, 'reserveFund' => 143.19, 'extras' => [['label' => 'gas', 'amount' => 29.96]], 'total' => 1605.09, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-81, 12, 0, 0), 'interest' => 0],
            ['id' => 33, 'unitId' => 33, 'competence' => $comp[0], 'ordinary' => 919.5, 'reserveFund' => 91.95, 'extras' => [['label' => 'gas', 'amount' => 46.38]], 'total' => 1057.83, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-83, 12, 0, 0), 'interest' => 0],
            ['id' => 34, 'unitId' => 34, 'competence' => $comp[0], 'ordinary' => 1025.01, 'reserveFund' => 102.5, 'extras' => [['label' => 'gas', 'amount' => 93.15]], 'total' => 1220.66, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-83, 12, 0, 0), 'interest' => 0],
            ['id' => 35, 'unitId' => 35, 'competence' => $comp[0], 'ordinary' => 1431.94, 'reserveFund' => 143.19, 'extras' => [['label' => 'gas', 'amount' => 101.31]], 'total' => 1676.44, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-80, 12, 0, 0), 'interest' => 0],
            ['id' => 36, 'unitId' => 36, 'competence' => $comp[0], 'ordinary' => 919.5, 'reserveFund' => 91.95, 'extras' => [['label' => 'gas', 'amount' => 50.33]], 'total' => 1061.78, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-79, 12, 0, 0), 'interest' => 0],
            ['id' => 37, 'unitId' => 37, 'competence' => $comp[0], 'ordinary' => 1025.01, 'reserveFund' => 102.5, 'extras' => [['label' => 'gas', 'amount' => 48.74]], 'total' => 1176.25, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-74, 12, 0, 0), 'interest' => 25.49],
            ['id' => 38, 'unitId' => 38, 'competence' => $comp[0], 'ordinary' => 1431.94, 'reserveFund' => 143.19, 'extras' => [['label' => 'gas', 'amount' => 89.24]], 'total' => 1664.37, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-85, 12, 0, 0), 'interest' => 0],
            ['id' => 39, 'unitId' => 39, 'competence' => $comp[0], 'ordinary' => 919.5, 'reserveFund' => 91.95, 'extras' => [['label' => 'gas', 'amount' => 113.71]], 'total' => 1125.16, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-84, 12, 0, 0), 'interest' => 0],
            ['id' => 40, 'unitId' => 40, 'competence' => $comp[0], 'ordinary' => 1025.01, 'reserveFund' => 102.5, 'extras' => [['label' => 'gas', 'amount' => 116.3]], 'total' => 1243.81, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-86, 12, 0, 0), 'interest' => 0],
            ['id' => 41, 'unitId' => 41, 'competence' => $comp[0], 'ordinary' => 1431.94, 'reserveFund' => 143.19, 'extras' => [['label' => 'gas', 'amount' => 105.02]], 'total' => 1680.15, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-85, 12, 0, 0), 'interest' => 0],
            ['id' => 42, 'unitId' => 42, 'competence' => $comp[0], 'ordinary' => 919.5, 'reserveFund' => 91.95, 'extras' => [['label' => 'gas', 'amount' => 76.41]], 'total' => 1087.86, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-86, 12, 0, 0), 'interest' => 0],
            ['id' => 43, 'unitId' => 43, 'competence' => $comp[0], 'ordinary' => 1025.01, 'reserveFund' => 102.5, 'extras' => [['label' => 'gas', 'amount' => 111.66]], 'total' => 1239.17, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-84, 12, 0, 0), 'interest' => 0],
            ['id' => 44, 'unitId' => 44, 'competence' => $comp[0], 'ordinary' => 1431.94, 'reserveFund' => 143.19, 'extras' => [['label' => 'gas', 'amount' => 122.05]], 'total' => 1697.18, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-68, 12, 0, 0), 'interest' => 40.16],
            ['id' => 45, 'unitId' => 45, 'competence' => $comp[0], 'ordinary' => 919.5, 'reserveFund' => 91.95, 'extras' => [['label' => 'gas', 'amount' => 64.73]], 'total' => 1076.18, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-81, 12, 0, 0), 'interest' => 0],
            ['id' => 46, 'unitId' => 46, 'competence' => $comp[0], 'ordinary' => 2080.11, 'reserveFund' => 208.01, 'extras' => [['label' => 'gas', 'amount' => 122.68]], 'total' => 2410.8, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-84, 12, 0, 0), 'interest' => 0],
            ['id' => 47, 'unitId' => 47, 'competence' => $comp[0], 'ordinary' => 1838.93, 'reserveFund' => 183.89, 'extras' => [['label' => 'gas', 'amount' => 114.43]], 'total' => 2137.25, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-83, 12, 0, 0), 'interest' => 0],
            ['id' => 48, 'unitId' => 48, 'competence' => $comp[0], 'ordinary' => 2411.74, 'reserveFund' => 241.17, 'extras' => [['label' => 'gas', 'amount' => 72.46]], 'total' => 2725.37, 'dueAt' => self::rel(-79, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-80, 12, 0, 0), 'interest' => 0],
            ['id' => 49, 'unitId' => 1, 'competence' => $comp[1], 'ordinary' => 1369.27, 'reserveFund' => 136.93, 'extras' => [['label' => 'gas', 'amount' => 77.74], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2037.15, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-52, 12, 0, 0), 'interest' => 0],
            ['id' => 50, 'unitId' => 2, 'competence' => $comp[1], 'ordinary' => 1120.31, 'reserveFund' => 112.03, 'extras' => [['label' => 'gas', 'amount' => 97.34], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1700.49, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-51, 12, 0, 0), 'interest' => 0],
            ['id' => 51, 'unitId' => 3, 'competence' => $comp[1], 'ordinary' => 1618.24, 'reserveFund' => 161.82, 'extras' => [['label' => 'gas', 'amount' => 55.22], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2370.9, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-55, 12, 0, 0), 'interest' => 0],
            ['id' => 52, 'unitId' => 4, 'competence' => $comp[1], 'ordinary' => 1369.27, 'reserveFund' => 136.93, 'extras' => [['label' => 'gas', 'amount' => 46.51], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2005.92, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-55, 12, 0, 0), 'interest' => 0],
            ['id' => 53, 'unitId' => 5, 'competence' => $comp[1], 'ordinary' => 1120.31, 'reserveFund' => 112.03, 'extras' => [['label' => 'gas', 'amount' => 30.49], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1633.64, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-53, 12, 0, 0), 'interest' => 0],
            ['id' => 54, 'unitId' => 6, 'competence' => $comp[1], 'ordinary' => 1618.24, 'reserveFund' => 161.82, 'extras' => [['label' => 'gas', 'amount' => 72.17], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2387.85, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-50, 12, 0, 0), 'interest' => 0],
            ['id' => 55, 'unitId' => 7, 'competence' => $comp[1], 'ordinary' => 1369.27, 'reserveFund' => 136.93, 'extras' => [['label' => 'gas', 'amount' => 65.29], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2024.7, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 56, 'unitId' => 8, 'competence' => $comp[1], 'ordinary' => 1120.31, 'reserveFund' => 112.03, 'extras' => [['label' => 'gas', 'amount' => 31.15], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1634.3, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-53, 12, 0, 0), 'interest' => 0],
            ['id' => 57, 'unitId' => 9, 'competence' => $comp[1], 'ordinary' => 1618.24, 'reserveFund' => 161.82, 'extras' => [['label' => 'gas', 'amount' => 98.56], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2414.24, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-49, 12, 0, 0), 'interest' => 0],
            ['id' => 58, 'unitId' => 10, 'competence' => $comp[1], 'ordinary' => 1369.27, 'reserveFund' => 136.93, 'extras' => [['label' => 'gas', 'amount' => 89.38], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2048.79, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-54, 12, 0, 0), 'interest' => 0],
            ['id' => 59, 'unitId' => 11, 'competence' => $comp[1], 'ordinary' => 1120.31, 'reserveFund' => 112.03, 'extras' => [['label' => 'gas', 'amount' => 117.57], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1720.72, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-51, 12, 0, 0), 'interest' => 0],
            ['id' => 60, 'unitId' => 12, 'competence' => $comp[1], 'ordinary' => 1618.24, 'reserveFund' => 161.82, 'extras' => [['label' => 'gas', 'amount' => 94.15], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2409.83, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'acordo', 'paidAt' => null, 'interest' => 0],
            ['id' => 61, 'unitId' => 13, 'competence' => $comp[1], 'ordinary' => 1369.27, 'reserveFund' => 136.93, 'extras' => [['label' => 'gas', 'amount' => 121.19], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2080.6, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-50, 12, 0, 0), 'interest' => 0],
            ['id' => 62, 'unitId' => 14, 'competence' => $comp[1], 'ordinary' => 1120.31, 'reserveFund' => 112.03, 'extras' => [['label' => 'gas', 'amount' => 115.52], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1718.67, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-51, 12, 0, 0), 'interest' => 0],
            ['id' => 63, 'unitId' => 15, 'competence' => $comp[1], 'ordinary' => 1618.24, 'reserveFund' => 161.82, 'extras' => [['label' => 'gas', 'amount' => 65.39], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2381.07, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-53, 12, 0, 0), 'interest' => 0],
            ['id' => 64, 'unitId' => 16, 'competence' => $comp[1], 'ordinary' => 1369.27, 'reserveFund' => 136.93, 'extras' => [['label' => 'gas', 'amount' => 41.47], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2000.88, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-49, 12, 0, 0), 'interest' => 0],
            ['id' => 65, 'unitId' => 17, 'competence' => $comp[1], 'ordinary' => 1120.31, 'reserveFund' => 112.03, 'extras' => [['label' => 'gas', 'amount' => 60.89], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1664.04, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-55, 12, 0, 0), 'interest' => 0],
            ['id' => 66, 'unitId' => 18, 'competence' => $comp[1], 'ordinary' => 1618.24, 'reserveFund' => 161.82, 'extras' => [['label' => 'gas', 'amount' => 85.67], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2401.35, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-53, 12, 0, 0), 'interest' => 0],
            ['id' => 67, 'unitId' => 19, 'competence' => $comp[1], 'ordinary' => 1369.27, 'reserveFund' => 136.93, 'extras' => [['label' => 'gas', 'amount' => 47.78], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2007.19, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 68, 'unitId' => 20, 'competence' => $comp[1], 'ordinary' => 1120.31, 'reserveFund' => 112.03, 'extras' => [['label' => 'gas', 'amount' => 120.96], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1724.11, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-54, 12, 0, 0), 'interest' => 0],
            ['id' => 69, 'unitId' => 21, 'competence' => $comp[1], 'ordinary' => 1618.24, 'reserveFund' => 161.82, 'extras' => [['label' => 'gas', 'amount' => 102.96], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2418.64, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-49, 12, 0, 0), 'interest' => 0],
            ['id' => 70, 'unitId' => 22, 'competence' => $comp[1], 'ordinary' => 2302.94, 'reserveFund' => 230.29, 'extras' => [['label' => 'gas', 'amount' => 102.84], ['label' => 'facadeWork', 'amount' => 762.24]], 'total' => 3398.31, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-51, 12, 0, 0), 'interest' => 0],
            ['id' => 71, 'unitId' => 23, 'competence' => $comp[1], 'ordinary' => 2053.97, 'reserveFund' => 205.4, 'extras' => [['label' => 'gas', 'amount' => 91.56], ['label' => 'facadeWork', 'amount' => 679.84]], 'total' => 3030.77, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-54, 12, 0, 0), 'interest' => 0],
            ['id' => 72, 'unitId' => 24, 'competence' => $comp[1], 'ordinary' => 2738.82, 'reserveFund' => 273.88, 'extras' => [['label' => 'gas', 'amount' => 52.37], ['label' => 'facadeWork', 'amount' => 906.53]], 'total' => 3971.6, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-54, 12, 0, 0), 'interest' => 0],
            ['id' => 73, 'unitId' => 25, 'competence' => $comp[1], 'ordinary' => 840.28, 'reserveFund' => 84.03, 'extras' => [['label' => 'gas', 'amount' => 87.46], ['label' => 'facadeWork', 'amount' => 278.12]], 'total' => 1289.89, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-50, 12, 0, 0), 'interest' => 0],
            ['id' => 74, 'unitId' => 26, 'competence' => $comp[1], 'ordinary' => 715.76, 'reserveFund' => 71.58, 'extras' => [['label' => 'gas', 'amount' => 39.31], ['label' => 'facadeWork', 'amount' => 236.91]], 'total' => 1063.56, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 75, 'unitId' => 27, 'competence' => $comp[1], 'ordinary' => 404.54, 'reserveFund' => 40.45, 'extras' => [['label' => 'gas', 'amount' => 80.96], ['label' => 'facadeWork', 'amount' => 133.9]], 'total' => 659.85, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-51, 12, 0, 0), 'interest' => 0],
            ['id' => 76, 'unitId' => 28, 'competence' => $comp[1], 'ordinary' => 1058.11, 'reserveFund' => 105.81, 'extras' => [['label' => 'gas', 'amount' => 89.04], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1603.18, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-54, 12, 0, 0), 'interest' => 0],
            ['id' => 77, 'unitId' => 29, 'competence' => $comp[1], 'ordinary' => 1478.19, 'reserveFund' => 147.82, 'extras' => [['label' => 'gas', 'amount' => 48.23], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2163.5, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-54, 12, 0, 0), 'interest' => 0],
            ['id' => 78, 'unitId' => 30, 'competence' => $comp[1], 'ordinary' => 949.2, 'reserveFund' => 94.92, 'extras' => [['label' => 'gas', 'amount' => 115.77], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1474.06, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-50, 12, 0, 0), 'interest' => 0],
            ['id' => 79, 'unitId' => 31, 'competence' => $comp[1], 'ordinary' => 1058.11, 'reserveFund' => 105.81, 'extras' => [['label' => 'gas', 'amount' => 119.31], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1633.45, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-50, 12, 0, 0), 'interest' => 0],
            ['id' => 80, 'unitId' => 32, 'competence' => $comp[1], 'ordinary' => 1478.19, 'reserveFund' => 147.82, 'extras' => [['label' => 'gas', 'amount' => 86.62], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2201.89, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-53, 12, 0, 0), 'interest' => 0],
            ['id' => 81, 'unitId' => 33, 'competence' => $comp[1], 'ordinary' => 949.2, 'reserveFund' => 94.92, 'extras' => [['label' => 'gas', 'amount' => 35.42], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1393.71, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'acordo', 'paidAt' => null, 'interest' => 0],
            ['id' => 82, 'unitId' => 34, 'competence' => $comp[1], 'ordinary' => 1058.11, 'reserveFund' => 105.81, 'extras' => [['label' => 'gas', 'amount' => 55.76], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1569.9, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-49, 12, 0, 0), 'interest' => 0],
            ['id' => 83, 'unitId' => 35, 'competence' => $comp[1], 'ordinary' => 1478.19, 'reserveFund' => 147.82, 'extras' => [['label' => 'gas', 'amount' => 48.82], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2164.09, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-51, 12, 0, 0), 'interest' => 0],
            ['id' => 84, 'unitId' => 36, 'competence' => $comp[1], 'ordinary' => 949.2, 'reserveFund' => 94.92, 'extras' => [['label' => 'gas', 'amount' => 75], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1433.29, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-50, 12, 0, 0), 'interest' => 0],
            ['id' => 85, 'unitId' => 37, 'competence' => $comp[1], 'ordinary' => 1058.11, 'reserveFund' => 105.81, 'extras' => [['label' => 'gas', 'amount' => 108.6], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1622.74, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-53, 12, 0, 0), 'interest' => 0],
            ['id' => 86, 'unitId' => 38, 'competence' => $comp[1], 'ordinary' => 1478.19, 'reserveFund' => 147.82, 'extras' => [['label' => 'gas', 'amount' => 49.02], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2164.29, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-55, 12, 0, 0), 'interest' => 0],
            ['id' => 87, 'unitId' => 39, 'competence' => $comp[1], 'ordinary' => 949.2, 'reserveFund' => 94.92, 'extras' => [['label' => 'gas', 'amount' => 98.72], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1457.01, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-49, 12, 0, 0), 'interest' => 0],
            ['id' => 88, 'unitId' => 40, 'competence' => $comp[1], 'ordinary' => 1058.11, 'reserveFund' => 105.81, 'extras' => [['label' => 'gas', 'amount' => 78.12], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1592.26, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-49, 12, 0, 0), 'interest' => 0],
            ['id' => 89, 'unitId' => 41, 'competence' => $comp[1], 'ordinary' => 1478.19, 'reserveFund' => 147.82, 'extras' => [['label' => 'gas', 'amount' => 54.49], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2169.76, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 90, 'unitId' => 42, 'competence' => $comp[1], 'ordinary' => 949.2, 'reserveFund' => 94.92, 'extras' => [['label' => 'gas', 'amount' => 75.99], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1434.28, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-53, 12, 0, 0), 'interest' => 0],
            ['id' => 91, 'unitId' => 43, 'competence' => $comp[1], 'ordinary' => 1058.11, 'reserveFund' => 105.81, 'extras' => [['label' => 'gas', 'amount' => 60.69], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1574.83, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-50, 12, 0, 0), 'interest' => 0],
            ['id' => 92, 'unitId' => 44, 'competence' => $comp[1], 'ordinary' => 1478.19, 'reserveFund' => 147.82, 'extras' => [['label' => 'gas', 'amount' => 108.8], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2224.07, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-55, 12, 0, 0), 'interest' => 0],
            ['id' => 93, 'unitId' => 45, 'competence' => $comp[1], 'ordinary' => 949.2, 'reserveFund' => 94.92, 'extras' => [['label' => 'gas', 'amount' => 56.53], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1414.82, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-55, 12, 0, 0), 'interest' => 0],
            ['id' => 94, 'unitId' => 46, 'competence' => $comp[1], 'ordinary' => 2147.29, 'reserveFund' => 214.73, 'extras' => [['label' => 'gas', 'amount' => 89.41], ['label' => 'facadeWork', 'amount' => 710.73]], 'total' => 3162.16, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-49, 12, 0, 0), 'interest' => 0],
            ['id' => 95, 'unitId' => 47, 'competence' => $comp[1], 'ordinary' => 1898.33, 'reserveFund' => 189.83, 'extras' => [['label' => 'gas', 'amount' => 33.86], ['label' => 'facadeWork', 'amount' => 628.32]], 'total' => 2750.34, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-53, 12, 0, 0), 'interest' => 0],
            ['id' => 96, 'unitId' => 48, 'competence' => $comp[1], 'ordinary' => 2489.64, 'reserveFund' => 248.96, 'extras' => [['label' => 'gas', 'amount' => 123.15], ['label' => 'facadeWork', 'amount' => 824.04]], 'total' => 3685.79, 'dueAt' => self::rel(-49, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-55, 12, 0, 0), 'interest' => 0],
            ['id' => 97, 'unitId' => 1, 'competence' => $comp[2], 'ordinary' => 1361.95, 'reserveFund' => 136.2, 'extras' => [['label' => 'gas', 'amount' => 41.97], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 1993.33, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-2, 12, 0, 0), 'interest' => 0],
            ['id' => 98, 'unitId' => 2, 'competence' => $comp[2], 'ordinary' => 1114.32, 'reserveFund' => 111.43, 'extras' => [['label' => 'gas', 'amount' => 120.24], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1716.8, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-1, 12, 0, 0), 'interest' => 0],
            ['id' => 99, 'unitId' => 3, 'competence' => $comp[2], 'ordinary' => 1609.58, 'reserveFund' => 160.96, 'extras' => [['label' => 'gas', 'amount' => 105.85], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2412.01, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-5, 12, 0, 0), 'interest' => 0],
            ['id' => 100, 'unitId' => 4, 'competence' => $comp[2], 'ordinary' => 1361.95, 'reserveFund' => 136.2, 'extras' => [['label' => 'gas', 'amount' => 42.55], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 1993.91, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 101, 'unitId' => 5, 'competence' => $comp[2], 'ordinary' => 1114.32, 'reserveFund' => 111.43, 'extras' => [['label' => 'gas', 'amount' => 122.86], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1719.42, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-3, 12, 0, 0), 'interest' => 0],
            ['id' => 102, 'unitId' => 6, 'competence' => $comp[2], 'ordinary' => 1609.58, 'reserveFund' => 160.96, 'extras' => [['label' => 'gas', 'amount' => 71.56], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2377.72, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 103, 'unitId' => 7, 'competence' => $comp[2], 'ordinary' => 1361.95, 'reserveFund' => 136.2, 'extras' => [['label' => 'gas', 'amount' => 78], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2029.36, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 104, 'unitId' => 8, 'competence' => $comp[2], 'ordinary' => 1114.32, 'reserveFund' => 111.43, 'extras' => [['label' => 'gas', 'amount' => 31.83], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1628.39, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-1, 12, 0, 0), 'interest' => 0],
            ['id' => 105, 'unitId' => 9, 'competence' => $comp[2], 'ordinary' => 1609.58, 'reserveFund' => 160.96, 'extras' => [['label' => 'gas', 'amount' => 34.53], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2340.69, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 106, 'unitId' => 10, 'competence' => $comp[2], 'ordinary' => 1361.95, 'reserveFund' => 136.2, 'extras' => [['label' => 'gas', 'amount' => 29.71], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 1981.07, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 107, 'unitId' => 11, 'competence' => $comp[2], 'ordinary' => 1114.32, 'reserveFund' => 111.43, 'extras' => [['label' => 'gas', 'amount' => 120.3], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1716.86, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 108, 'unitId' => 12, 'competence' => $comp[2], 'ordinary' => 1609.58, 'reserveFund' => 160.96, 'extras' => [['label' => 'gas', 'amount' => 65.82], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2371.98, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 109, 'unitId' => 13, 'competence' => $comp[2], 'ordinary' => 1361.95, 'reserveFund' => 136.2, 'extras' => [['label' => 'gas', 'amount' => 77.4], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2028.76, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 110, 'unitId' => 14, 'competence' => $comp[2], 'ordinary' => 1114.32, 'reserveFund' => 111.43, 'extras' => [['label' => 'gas', 'amount' => 59.3], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1655.86, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-4, 12, 0, 0), 'interest' => 0],
            ['id' => 111, 'unitId' => 15, 'competence' => $comp[2], 'ordinary' => 1609.58, 'reserveFund' => 160.96, 'extras' => [['label' => 'gas', 'amount' => 61.89], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2368.05, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 112, 'unitId' => 16, 'competence' => $comp[2], 'ordinary' => 1361.95, 'reserveFund' => 136.2, 'extras' => [['label' => 'gas', 'amount' => 69.68], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2021.04, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 113, 'unitId' => 17, 'competence' => $comp[2], 'ordinary' => 1114.32, 'reserveFund' => 111.43, 'extras' => [['label' => 'gas', 'amount' => 47.13], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1643.69, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 114, 'unitId' => 18, 'competence' => $comp[2], 'ordinary' => 1609.58, 'reserveFund' => 160.96, 'extras' => [['label' => 'gas', 'amount' => 53.2], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2359.36, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 115, 'unitId' => 19, 'competence' => $comp[2], 'ordinary' => 1361.95, 'reserveFund' => 136.2, 'extras' => [['label' => 'gas', 'amount' => 54.27], ['label' => 'facadeWork', 'amount' => 453.21]], 'total' => 2005.63, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 116, 'unitId' => 20, 'competence' => $comp[2], 'ordinary' => 1114.32, 'reserveFund' => 111.43, 'extras' => [['label' => 'gas', 'amount' => 119.45], ['label' => 'facadeWork', 'amount' => 370.81]], 'total' => 1716.01, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 117, 'unitId' => 21, 'competence' => $comp[2], 'ordinary' => 1609.58, 'reserveFund' => 160.96, 'extras' => [['label' => 'gas', 'amount' => 69.19], ['label' => 'facadeWork', 'amount' => 535.62]], 'total' => 2375.35, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-5, 12, 0, 0), 'interest' => 0],
            ['id' => 118, 'unitId' => 22, 'competence' => $comp[2], 'ordinary' => 2290.62, 'reserveFund' => 229.06, 'extras' => [['label' => 'gas', 'amount' => 114.32], ['label' => 'facadeWork', 'amount' => 762.24]], 'total' => 3396.24, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 119, 'unitId' => 23, 'competence' => $comp[2], 'ordinary' => 2042.99, 'reserveFund' => 204.3, 'extras' => [['label' => 'gas', 'amount' => 95.71], ['label' => 'facadeWork', 'amount' => 679.84]], 'total' => 3022.84, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 120, 'unitId' => 24, 'competence' => $comp[2], 'ordinary' => 2724.16, 'reserveFund' => 272.42, 'extras' => [['label' => 'gas', 'amount' => 96.08], ['label' => 'facadeWork', 'amount' => 906.53]], 'total' => 3999.19, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 121, 'unitId' => 25, 'competence' => $comp[2], 'ordinary' => 835.79, 'reserveFund' => 83.58, 'extras' => [['label' => 'gas', 'amount' => 118.91], ['label' => 'facadeWork', 'amount' => 278.12]], 'total' => 1316.4, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 122, 'unitId' => 26, 'competence' => $comp[2], 'ordinary' => 711.94, 'reserveFund' => 71.19, 'extras' => [['label' => 'gas', 'amount' => 72.03], ['label' => 'facadeWork', 'amount' => 236.91]], 'total' => 1092.07, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 123, 'unitId' => 27, 'competence' => $comp[2], 'ordinary' => 402.38, 'reserveFund' => 40.24, 'extras' => [['label' => 'gas', 'amount' => 46.76], ['label' => 'facadeWork', 'amount' => 133.9]], 'total' => 623.28, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-4, 12, 0, 0), 'interest' => 0],
            ['id' => 124, 'unitId' => 28, 'competence' => $comp[2], 'ordinary' => 1052.46, 'reserveFund' => 105.25, 'extras' => [['label' => 'gas', 'amount' => 93.23], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1601.16, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 125, 'unitId' => 29, 'competence' => $comp[2], 'ordinary' => 1470.28, 'reserveFund' => 147.03, 'extras' => [['label' => 'gas', 'amount' => 89.51], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2196.08, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 126, 'unitId' => 30, 'competence' => $comp[2], 'ordinary' => 944.12, 'reserveFund' => 94.41, 'extras' => [['label' => 'gas', 'amount' => 37.59], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1390.29, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 127, 'unitId' => 31, 'competence' => $comp[2], 'ordinary' => 1052.46, 'reserveFund' => 105.25, 'extras' => [['label' => 'gas', 'amount' => 111.83], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1619.76, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 128, 'unitId' => 32, 'competence' => $comp[2], 'ordinary' => 1470.28, 'reserveFund' => 147.03, 'extras' => [['label' => 'gas', 'amount' => 61.29], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2167.86, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 129, 'unitId' => 33, 'competence' => $comp[2], 'ordinary' => 944.12, 'reserveFund' => 94.41, 'extras' => [['label' => 'gas', 'amount' => 114.9], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1467.6, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 130, 'unitId' => 34, 'competence' => $comp[2], 'ordinary' => 1052.46, 'reserveFund' => 105.25, 'extras' => [['label' => 'gas', 'amount' => 41.42], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1549.35, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-2, 12, 0, 0), 'interest' => 0],
            ['id' => 131, 'unitId' => 35, 'competence' => $comp[2], 'ordinary' => 1470.28, 'reserveFund' => 147.03, 'extras' => [['label' => 'gas', 'amount' => 47.9], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2154.47, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 132, 'unitId' => 36, 'competence' => $comp[2], 'ordinary' => 944.12, 'reserveFund' => 94.41, 'extras' => [['label' => 'gas', 'amount' => 78.08], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1430.78, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 133, 'unitId' => 37, 'competence' => $comp[2], 'ordinary' => 1052.46, 'reserveFund' => 105.25, 'extras' => [['label' => 'gas', 'amount' => 84.91], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1592.84, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 134, 'unitId' => 38, 'competence' => $comp[2], 'ordinary' => 1470.28, 'reserveFund' => 147.03, 'extras' => [['label' => 'gas', 'amount' => 87.32], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2193.89, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 135, 'unitId' => 39, 'competence' => $comp[2], 'ordinary' => 944.12, 'reserveFund' => 94.41, 'extras' => [['label' => 'gas', 'amount' => 97.69], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1450.39, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 136, 'unitId' => 40, 'competence' => $comp[2], 'ordinary' => 1052.46, 'reserveFund' => 105.25, 'extras' => [['label' => 'gas', 'amount' => 34.22], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1542.15, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-4, 12, 0, 0), 'interest' => 0],
            ['id' => 137, 'unitId' => 41, 'competence' => $comp[2], 'ordinary' => 1470.28, 'reserveFund' => 147.03, 'extras' => [['label' => 'gas', 'amount' => 109.93], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2216.5, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 138, 'unitId' => 42, 'competence' => $comp[2], 'ordinary' => 944.12, 'reserveFund' => 94.41, 'extras' => [['label' => 'gas', 'amount' => 103.51], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1456.21, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 139, 'unitId' => 43, 'competence' => $comp[2], 'ordinary' => 1052.46, 'reserveFund' => 105.25, 'extras' => [['label' => 'gas', 'amount' => 117.51], ['label' => 'facadeWork', 'amount' => 350.22]], 'total' => 1625.44, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 140, 'unitId' => 44, 'competence' => $comp[2], 'ordinary' => 1470.28, 'reserveFund' => 147.03, 'extras' => [['label' => 'gas', 'amount' => 113.98], ['label' => 'facadeWork', 'amount' => 489.26]], 'total' => 2220.55, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 141, 'unitId' => 45, 'competence' => $comp[2], 'ordinary' => 944.12, 'reserveFund' => 94.41, 'extras' => [['label' => 'gas', 'amount' => 31.93], ['label' => 'facadeWork', 'amount' => 314.17]], 'total' => 1384.63, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 142, 'unitId' => 46, 'competence' => $comp[2], 'ordinary' => 2135.81, 'reserveFund' => 213.58, 'extras' => [['label' => 'gas', 'amount' => 90.36], ['label' => 'facadeWork', 'amount' => 710.73]], 'total' => 3150.48, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'paga', 'paidAt' => self::rel(-3, 12, 0, 0), 'interest' => 0],
            ['id' => 143, 'unitId' => 47, 'competence' => $comp[2], 'ordinary' => 1888.18, 'reserveFund' => 188.82, 'extras' => [['label' => 'gas', 'amount' => 57.86], ['label' => 'facadeWork', 'amount' => 628.32]], 'total' => 2763.18, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
            ['id' => 144, 'unitId' => 48, 'competence' => $comp[2], 'ordinary' => 2476.33, 'reserveFund' => 247.63, 'extras' => [['label' => 'gas', 'amount' => 44.42], ['label' => 'facadeWork', 'amount' => 824.04]], 'total' => 3592.42, 'dueAt' => self::rel(13, 12, 0, 0), 'status' => 'aberta', 'paidAt' => null, 'interest' => 0],
        ];
    }

    /** As reservas de área comum — nenhuma bloqueante se sobrepõe nos dados. */
    public static function bookings(): array
    {
        return self::$cache['bookings'] ??= [
            ['id' => 1, 'areaId' => 1, 'unitId' => 5, 'date' => self::dateOffset(-26), 'startHour' => 18, 'endHour' => 23, 'status' => 'aprovada', 'fee' => 180, 'note' => '#meeting'],
            ['id' => 2, 'areaId' => 1, 'unitId' => 12, 'date' => self::dateOffset(-19), 'startHour' => 19, 'endHour' => 23, 'status' => 'aprovada', 'fee' => 180, 'note' => ''],
            ['id' => 3, 'areaId' => 1, 'unitId' => 23, 'date' => self::dateOffset(-12), 'startHour' => 18, 'endHour' => 23, 'status' => 'aprovada', 'fee' => 180, 'note' => '#meeting'],
            ['id' => 4, 'areaId' => 1, 'unitId' => 31, 'date' => self::dateOffset(-5), 'startHour' => 19, 'endHour' => 23, 'status' => 'aprovada', 'fee' => 180, 'note' => '#'],
            ['id' => 5, 'areaId' => 1, 'unitId' => 8, 'date' => self::dateOffset(4), 'startHour' => 18, 'endHour' => 23, 'status' => 'solicitada', 'fee' => 180, 'note' => '#meeting'],
            ['id' => 6, 'areaId' => 1, 'unitId' => 17, 'date' => self::dateOffset(11), 'startHour' => 19, 'endHour' => 23, 'status' => 'aprovada', 'fee' => 180, 'note' => '#training'],
            ['id' => 7, 'areaId' => 1, 'unitId' => 44, 'date' => self::dateOffset(19), 'startHour' => 18, 'endHour' => 23, 'status' => 'aprovada', 'fee' => 180, 'note' => '#training'],
            ['id' => 8, 'areaId' => 1, 'unitId' => 2, 'date' => self::dateOffset(26), 'startHour' => 19, 'endHour' => 23, 'status' => 'aprovada', 'fee' => 180, 'note' => ''],
            ['id' => 9, 'areaId' => 2, 'unitId' => 3, 'date' => self::dateOffset(-24), 'startHour' => 12, 'endHour' => 16, 'status' => 'aprovada', 'fee' => 90, 'note' => '#birthday'],
            ['id' => 10, 'areaId' => 2, 'unitId' => 14, 'date' => self::dateOffset(-17), 'startHour' => 12, 'endHour' => 17, 'status' => 'aprovada', 'fee' => 90, 'note' => '#family'],
            ['id' => 11, 'areaId' => 2, 'unitId' => 27, 'date' => self::dateOffset(-10), 'startHour' => 18, 'endHour' => 22, 'status' => 'aprovada', 'fee' => 90, 'note' => '#family'],
            ['id' => 12, 'areaId' => 2, 'unitId' => 36, 'date' => self::dateOffset(-3), 'startHour' => 12, 'endHour' => 16, 'status' => 'aprovada', 'fee' => 90, 'note' => '#family'],
            ['id' => 13, 'areaId' => 2, 'unitId' => 9, 'date' => self::dateOffset(1), 'startHour' => 12, 'endHour' => 17, 'status' => 'aprovada', 'fee' => 90, 'note' => '#'],
            ['id' => 14, 'areaId' => 2, 'unitId' => 21, 'date' => self::dateOffset(6), 'startHour' => 18, 'endHour' => 22, 'status' => 'aprovada', 'fee' => 90, 'note' => '#training'],
            ['id' => 15, 'areaId' => 2, 'unitId' => 33, 'date' => self::dateOffset(13), 'startHour' => 12, 'endHour' => 16, 'status' => 'solicitada', 'fee' => 90, 'note' => '#kidsParty'],
            ['id' => 16, 'areaId' => 2, 'unitId' => 40, 'date' => self::dateOffset(20), 'startHour' => 18, 'endHour' => 22, 'status' => 'aprovada', 'fee' => 90, 'note' => '#family'],
            ['id' => 17, 'areaId' => 2, 'unitId' => 11, 'date' => self::dateOffset(27), 'startHour' => 12, 'endHour' => 17, 'status' => 'aprovada', 'fee' => 90, 'note' => ''],
            ['id' => 18, 'areaId' => 3, 'unitId' => 6, 'date' => self::dateOffset(-20), 'startHour' => 9, 'endHour' => 11, 'status' => 'aprovada', 'fee' => 0, 'note' => ''],
            ['id' => 19, 'areaId' => 3, 'unitId' => 15, 'date' => self::dateOffset(-13), 'startHour' => 17, 'endHour' => 19, 'status' => 'aprovada', 'fee' => 0, 'note' => '#training'],
            ['id' => 20, 'areaId' => 3, 'unitId' => 28, 'date' => self::dateOffset(-6), 'startHour' => 9, 'endHour' => 11, 'status' => 'aprovada', 'fee' => 0, 'note' => '#birthday'],
            ['id' => 21, 'areaId' => 3, 'unitId' => 37, 'date' => self::dateOffset(-2), 'startHour' => 19, 'endHour' => 21, 'status' => 'aprovada', 'fee' => 0, 'note' => '#training'],
            ['id' => 22, 'areaId' => 3, 'unitId' => 4, 'date' => self::dateOffset(2), 'startHour' => 9, 'endHour' => 11, 'status' => 'aprovada', 'fee' => 0, 'note' => ''],
            ['id' => 23, 'areaId' => 3, 'unitId' => 18, 'date' => self::dateOffset(5), 'startHour' => 17, 'endHour' => 19, 'status' => 'aprovada', 'fee' => 0, 'note' => '#birthday'],
            ['id' => 24, 'areaId' => 3, 'unitId' => 25, 'date' => self::dateOffset(9), 'startHour' => 19, 'endHour' => 21, 'status' => 'aprovada', 'fee' => 0, 'note' => '#family'],
            ['id' => 25, 'areaId' => 3, 'unitId' => 43, 'date' => self::dateOffset(16), 'startHour' => 9, 'endHour' => 11, 'status' => 'solicitada', 'fee' => 0, 'note' => '#kidsParty'],
            ['id' => 26, 'areaId' => 3, 'unitId' => 30, 'date' => self::dateOffset(23), 'startHour' => 17, 'endHour' => 19, 'status' => 'aprovada', 'fee' => 0, 'note' => '#family'],
            ['id' => 27, 'areaId' => 4, 'unitId' => 7, 'date' => self::dateOffset(-22), 'startHour' => 10, 'endHour' => 13, 'status' => 'aprovada', 'fee' => 0, 'note' => '#family'],
            ['id' => 28, 'areaId' => 4, 'unitId' => 16, 'date' => self::dateOffset(-9), 'startHour' => 14, 'endHour' => 17, 'status' => 'aprovada', 'fee' => 0, 'note' => '#birthday'],
            ['id' => 29, 'areaId' => 4, 'unitId' => 29, 'date' => self::dateOffset(-1), 'startHour' => 10, 'endHour' => 13, 'status' => 'aprovada', 'fee' => 0, 'note' => '#kidsParty'],
            ['id' => 30, 'areaId' => 4, 'unitId' => 10, 'date' => self::dateOffset(3), 'startHour' => 14, 'endHour' => 17, 'status' => 'solicitada', 'fee' => 0, 'note' => ''],
            ['id' => 31, 'areaId' => 4, 'unitId' => 22, 'date' => self::dateOffset(8), 'startHour' => 10, 'endHour' => 13, 'status' => 'aprovada', 'fee' => 0, 'note' => '#meeting'],
            ['id' => 32, 'areaId' => 4, 'unitId' => 35, 'date' => self::dateOffset(15), 'startHour' => 14, 'endHour' => 17, 'status' => 'aprovada', 'fee' => 0, 'note' => '#kidsParty'],
            ['id' => 33, 'areaId' => 4, 'unitId' => 47, 'date' => self::dateOffset(22), 'startHour' => 10, 'endHour' => 13, 'status' => 'aprovada', 'fee' => 0, 'note' => '#'],
            ['id' => 34, 'areaId' => 5, 'unitId' => 13, 'date' => self::dateOffset(-15), 'startHour' => 8, 'endHour' => 12, 'status' => 'aprovada', 'fee' => 0, 'note' => '#birthday'],
            ['id' => 35, 'areaId' => 5, 'unitId' => 24, 'date' => self::dateOffset(-8), 'startHour' => 13, 'endHour' => 16, 'status' => 'aprovada', 'fee' => 0, 'note' => '#training'],
            ['id' => 36, 'areaId' => 5, 'unitId' => 32, 'date' => self::dateOffset(-4), 'startHour' => 8, 'endHour' => 12, 'status' => 'aprovada', 'fee' => 0, 'note' => ''],
            ['id' => 37, 'areaId' => 5, 'unitId' => 19, 'date' => self::dateOffset(1), 'startHour' => 13, 'endHour' => 16, 'status' => 'aprovada', 'fee' => 0, 'note' => ''],
            ['id' => 38, 'areaId' => 5, 'unitId' => 26, 'date' => self::dateOffset(7), 'startHour' => 8, 'endHour' => 12, 'status' => 'aprovada', 'fee' => 0, 'note' => '#'],
            ['id' => 39, 'areaId' => 5, 'unitId' => 38, 'date' => self::dateOffset(14), 'startHour' => 13, 'endHour' => 16, 'status' => 'aprovada', 'fee' => 0, 'note' => '#'],
            ['id' => 40, 'areaId' => 5, 'unitId' => 45, 'date' => self::dateOffset(21), 'startHour' => 8, 'endHour' => 12, 'status' => 'solicitada', 'fee' => 0, 'note' => ''],
            ['id' => 41, 'areaId' => 5, 'unitId' => 20, 'date' => self::dateOffset(28), 'startHour' => 13, 'endHour' => 16, 'status' => 'aprovada', 'fee' => 0, 'note' => '#birthday'],
        ];
    }

    /** As 3 assembleias — uma encerrada com ata, uma em votação, uma convocada. */
    public static function assemblies(): array
    {
        return self::$cache['assemblies'] ??= [
            [
                'id' => 1,
                'code' => 'AGO-2026-01',
                'title' => 'Assembleia geral ordinária — prestação de contas e orçamento',
                'kind' => 'ordinaria',
                'calledAt' => self::rel(-64, 9, 0, 0),
                'happensAt' => self::rel(-44, 19, 0, 0),
                'quorumPercent' => 50,
                'agenda' => [
                    ['id' => 1, 'title' => 'accounts', 'description' => 'Apreciação das contas do exercício anterior, com o parecer do conselho fiscal e o balancete consolidado.', 'options' => ['approve', 'reject', 'abstain']],
                    ['id' => 2, 'title' => 'budget', 'description' => 'Aprovação da previsão orçamentária e do valor da cota ordinária para os próximos doze meses.', 'options' => ['approve', 'reject', 'abstain']],
                    ['id' => 3, 'title' => 'council', 'description' => 'Eleição dos três membros do conselho fiscal para o mandato de um ano.', 'options' => ['chapaA', 'chapaB', 'abstain']],
                ],
                'votes' => [
                    ['itemId' => 1, 'unitId' => 1, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 2, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 3, 'option' => 'reject', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 4, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 5, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 6, 'option' => 'reject', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 8, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 9, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 10, 'option' => 'abstain', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 11, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 12, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 13, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 14, 'option' => 'reject', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 15, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 16, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 17, 'option' => 'reject', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 18, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 20, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 21, 'option' => 'abstain', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 22, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 23, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 24, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 25, 'option' => 'reject', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 27, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 28, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 29, 'option' => 'reject', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 30, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 31, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 32, 'option' => 'abstain', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 1, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 2, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 3, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 4, 'option' => 'reject', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 5, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 6, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 8, 'option' => 'reject', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 9, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 10, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 11, 'option' => 'abstain', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 12, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 13, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 14, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 15, 'option' => 'reject', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 16, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 17, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 18, 'option' => 'reject', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 20, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 21, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 22, 'option' => 'abstain', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 23, 'option' => 'approve', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 24, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 25, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 27, 'option' => 'reject', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 28, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 29, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 30, 'option' => 'reject', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 31, 'option' => 'approve', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 32, 'option' => 'approve', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 1, 'option' => 'abstain', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 2, 'option' => 'chapaA', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 3, 'option' => 'chapaA', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 4, 'option' => 'chapaA', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 5, 'option' => 'chapaB', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 6, 'option' => 'chapaA', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 8, 'option' => 'chapaA', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 9, 'option' => 'chapaB', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 10, 'option' => 'chapaA', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 11, 'option' => 'chapaA', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 12, 'option' => 'abstain', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 13, 'option' => 'chapaA', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 14, 'option' => 'chapaA', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 15, 'option' => 'chapaA', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 16, 'option' => 'chapaB', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 17, 'option' => 'chapaA', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 18, 'option' => 'chapaA', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 20, 'option' => 'chapaB', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 21, 'option' => 'chapaA', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 22, 'option' => 'chapaA', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 23, 'option' => 'abstain', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 24, 'option' => 'chapaA', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 25, 'option' => 'chapaA', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 27, 'option' => 'chapaA', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 28, 'option' => 'chapaB', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 29, 'option' => 'chapaA', 'at' => self::rel(-43, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 30, 'option' => 'chapaA', 'at' => self::rel(-42, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 31, 'option' => 'chapaB', 'at' => self::rel(-44, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 32, 'option' => 'chapaA', 'at' => self::rel(-43, 20, 0, 0)],
                ],
                'minutes' => 'Aos quarenta e quatro dias antes desta data, em segunda convocação, reuniram-se os condôminos do Residencial Alameda dos Ipês. Verificado o quórum pela soma das frações ideais presentes, o síndico abriu os trabalhos. As contas do exercício foram aprovadas, bem como a previsão orçamentária apresentada. Foi eleito o conselho fiscal para o mandato de um ano. Nada mais havendo a tratar, lavrou-se a presente ata.',
            ],
            [
                'id' => 2,
                'code' => 'AGE-2026-02',
                'title' => 'Assembleia geral extraordinária — obra da fachada e portaria remota',
                'kind' => 'extraordinaria',
                'calledAt' => self::rel(-21, 9, 0, 0),
                'happensAt' => self::rel(-2, 19, 0, 0),
                'quorumPercent' => 50,
                'agenda' => [
                    ['id' => 1, 'title' => 'facade', 'description' => 'Contratação da empresa vencedora da concorrência para a recuperação da fachada, em seis parcelas rateadas pela fração ideal.', 'options' => ['approve', 'reject', 'abstain']],
                    ['id' => 2, 'title' => 'remoteConcierge', 'description' => 'Substituição da portaria presencial noturna por portaria remota com clausura e monitoramento em tempo real.', 'options' => ['approve', 'reject', 'abstain']],
                    ['id' => 3, 'title' => 'petRules', 'description' => 'Revisão do capítulo do regimento interno que trata da circulação de animais nas áreas comuns.', 'options' => ['approve', 'reject', 'abstain']],
                ],
                'votes' => [
                    ['itemId' => 1, 'unitId' => 1, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 2, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 3, 'option' => 'reject', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 4, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 5, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 6, 'option' => 'reject', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 8, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 9, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 10, 'option' => 'abstain', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 11, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 12, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 13, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 14, 'option' => 'reject', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 15, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 16, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 17, 'option' => 'reject', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 18, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 20, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 21, 'option' => 'abstain', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 22, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 23, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 25, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 1, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 2, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 3, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 4, 'option' => 'reject', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 5, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 6, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 8, 'option' => 'reject', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 9, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 10, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 11, 'option' => 'abstain', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 12, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 13, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 14, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 15, 'option' => 'reject', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 16, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 17, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 18, 'option' => 'reject', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 20, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 21, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 22, 'option' => 'abstain', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 23, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 2, 'unitId' => 25, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 1, 'option' => 'abstain', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 2, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 3, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 4, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 5, 'option' => 'reject', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 6, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 8, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 9, 'option' => 'reject', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 10, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 11, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 12, 'option' => 'abstain', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 13, 'option' => 'approve', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 14, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 15, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 16, 'option' => 'reject', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 17, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 18, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 20, 'option' => 'reject', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 21, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 22, 'option' => 'approve', 'at' => self::rel(-1, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 23, 'option' => 'abstain', 'at' => self::rel(0, 20, 0, 0)],
                    ['itemId' => 3, 'unitId' => 25, 'option' => 'approve', 'at' => self::rel(-2, 20, 0, 0)],
                    ['itemId' => 1, 'unitId' => 7, 'option' => 'approve', 'at' => self::rel(-2, 21, 0, 0)],
                ],
                'minutes' => null,
            ],
            [
                'id' => 3,
                'code' => 'AGE-2026-03',
                'title' => 'Assembleia geral extraordinária — reforma do playground',
                'kind' => 'extraordinaria',
                'calledAt' => self::rel(-3, 9, 0, 0),
                'happensAt' => self::rel(18, 19, 0, 0),
                'quorumPercent' => 33.34,
                'agenda' => [
                    ['id' => 1, 'title' => 'playground', 'description' => 'Uso do saldo do fundo de reserva na troca do piso e dos brinquedos do playground, conforme três orçamentos anexos.', 'options' => ['approve', 'reject', 'abstain']],
                    ['id' => 2, 'title' => 'shadeSail', 'description' => 'Instalação de cobertura de sombreamento sobre a área do playground e a piscina infantil.', 'options' => ['approve', 'reject', 'abstain']],
                ],
                'votes' => [
                ],
                'minutes' => null,
            ],
        ];
    }

    /** As ~30 ocorrências — prazo derivado da prioridade (SLA_DAYS). */
    public static function tickets(): array
    {
        return self::$cache['tickets'] ??= [
            [
                'id' => 1,
                'unitId' => 5,
                'openedById' => 6,
                'kind' => 'manutencao',
                'title' => 'Infiltração no teto do banheiro social',
                'description' => 'Mancha de umidade aumentando desde a última chuva forte; parece vir da prumada da unidade de cima.',
                'priority' => 'alta',
                'status' => 'em-andamento',
                'openedAt' => self::rel(-3, 9, 0, 0),
                'dueAt' => self::rel(-2, 9, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-3, 9, 0, 0), 'byId' => 6, 'text' => '#received'],
                    ['at' => self::rel(-3, 19, 0, 0), 'byId' => 2, 'text' => '#assigned'],
                ],
            ],
            [
                'id' => 2,
                'unitId' => 12,
                'openedById' => 13,
                'kind' => 'barulho',
                'title' => 'Obra fora do horário permitido',
                'description' => 'Furadeira depois das 22h por três noites seguidas no andar de cima.',
                'priority' => 'media',
                'status' => 'resolvida',
                'openedAt' => self::rel(-18, 10, 0, 0),
                'dueAt' => self::rel(-15, 10, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-18, 10, 0, 0), 'byId' => 13, 'text' => '#received'],
                    ['at' => self::rel(-18, 20, 0, 0), 'byId' => 1, 'text' => '#visited'],
                    ['at' => self::rel(-17, 6, 0, 0), 'byId' => 1, 'text' => '#quoted'],
                    ['at' => self::rel(-17, 20, 0, 0), 'byId' => 1, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 3,
                'unitId' => 19,
                'openedById' => 20,
                'kind' => 'seguranca',
                'title' => 'Portão da garagem não fecha por completo',
                'description' => 'O portão trava a dez centímetros do fim do curso e fica aberto até alguém empurrar.',
                'priority' => 'alta',
                'status' => 'resolvida',
                'openedAt' => self::rel(-22, 11, 0, 0),
                'dueAt' => self::rel(-21, 11, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-22, 11, 0, 0), 'byId' => 20, 'text' => '#received'],
                    ['at' => self::rel(-22, 21, 0, 0), 'byId' => 2, 'text' => '#quoted'],
                    ['at' => self::rel(-21, 7, 0, 0), 'byId' => 2, 'text' => '#scheduled'],
                    ['at' => self::rel(-21, 21, 0, 0), 'byId' => 2, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 4,
                'unitId' => 27,
                'openedById' => 28,
                'kind' => 'limpeza',
                'title' => 'Lixeira do subsolo transbordando',
                'description' => 'A coleta não passou na segunda e o cheiro tomou o corredor do estacionamento.',
                'priority' => 'media',
                'status' => 'resolvida',
                'openedAt' => self::rel(-14, 12, 0, 0),
                'dueAt' => self::rel(-11, 12, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-14, 12, 0, 0), 'byId' => 28, 'text' => '#received'],
                    ['at' => self::rel(-14, 22, 0, 0), 'byId' => 2, 'text' => '#scheduled'],
                    ['at' => self::rel(-13, 8, 0, 0), 'byId' => 2, 'text' => '#fixed'],
                    ['at' => self::rel(-13, 22, 0, 0), 'byId' => 2, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 5,
                'unitId' => 33,
                'openedById' => 34,
                'kind' => 'manutencao',
                'title' => 'Lâmpada queimada na escada de emergência',
                'description' => 'Dois lances sem iluminação entre o 4º e o 6º andar do bloco B.',
                'priority' => 'baixa',
                'status' => 'aberta',
                'openedAt' => self::rel(-4, 13, 0, 0),
                'dueAt' => self::rel(3, 13, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-4, 13, 0, 0), 'byId' => 34, 'text' => '#received'],
                ],
            ],
            [
                'id' => 6,
                'unitId' => 41,
                'openedById' => 42,
                'kind' => 'manutencao',
                'title' => 'Elevador social parando fora do nível',
                'description' => 'Desnível de uns três centímetros na parada do térreo; já tropeçaram duas vezes.',
                'priority' => 'alta',
                'status' => 'em-andamento',
                'openedAt' => self::rel(-2, 14, 0, 0),
                'dueAt' => self::rel(-1, 14, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-2, 14, 0, 0), 'byId' => 42, 'text' => '#received'],
                    ['at' => self::rel(-1, 0, 0, 0), 'byId' => 1, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 7,
                'unitId' => 8,
                'openedById' => 9,
                'kind' => 'barulho',
                'title' => 'Festa no salão além do horário',
                'description' => 'Som alto até depois da uma da manhã no sábado.',
                'priority' => 'media',
                'status' => 'resolvida',
                'openedAt' => self::rel(-26, 15, 0, 0),
                'dueAt' => self::rel(-23, 15, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-26, 15, 0, 0), 'byId' => 9, 'text' => '#received'],
                    ['at' => self::rel(-25, 1, 0, 0), 'byId' => 1, 'text' => '#waiting'],
                    ['at' => self::rel(-25, 11, 0, 0), 'byId' => 1, 'text' => '#received'],
                    ['at' => self::rel(-24, 1, 0, 0), 'byId' => 1, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 8,
                'unitId' => 15,
                'openedById' => 16,
                'kind' => 'seguranca',
                'title' => 'Interfone da unidade sem áudio',
                'description' => 'A imagem aparece, mas não sai som nos dois sentidos.',
                'priority' => 'media',
                'status' => 'em-andamento',
                'openedAt' => self::rel(-1, 22, 25, 43),
                'dueAt' => self::rel(2, 22, 25, 43),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-1, 22, 25, 43), 'byId' => 16, 'text' => '#received'],
                    ['at' => self::rel(0, 8, 25, 43), 'byId' => 2, 'text' => '#received'],
                ],
            ],
            [
                'id' => 9,
                'unitId' => 22,
                'openedById' => 23,
                'kind' => 'limpeza',
                'title' => 'Área da piscina com folhas acumuladas',
                'description' => 'O deck ficou escorregadio depois do vendaval de terça.',
                'priority' => 'baixa',
                'status' => 'resolvida',
                'openedAt' => self::rel(-11, 9, 0, 0),
                'dueAt' => self::rel(-4, 9, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-11, 9, 0, 0), 'byId' => 23, 'text' => '#received'],
                    ['at' => self::rel(-11, 19, 0, 0), 'byId' => 2, 'text' => '#assigned'],
                    ['at' => self::rel(-10, 5, 0, 0), 'byId' => 2, 'text' => '#visited'],
                    ['at' => self::rel(-10, 19, 0, 0), 'byId' => 2, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 10,
                'unitId' => 30,
                'openedById' => 31,
                'kind' => 'manutencao',
                'title' => 'Vazamento no registro da coluna de água fria',
                'description' => 'Gotejamento constante no shaft do 3º andar, com marca no forro.',
                'priority' => 'alta',
                'status' => 'aberta',
                'openedAt' => self::rel(-4, 10, 0, 0),
                'dueAt' => self::rel(-3, 10, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-4, 10, 0, 0), 'byId' => 31, 'text' => '#received'],
                ],
            ],
            [
                'id' => 11,
                'unitId' => 37,
                'openedById' => 38,
                'kind' => 'outro',
                'title' => 'Vaga de visitante ocupada por morador',
                'description' => 'O mesmo carro passa a noite na vaga rotativa há uma semana.',
                'priority' => 'baixa',
                'status' => 'em-andamento',
                'openedAt' => self::rel(-5, 11, 0, 0),
                'dueAt' => self::rel(2, 11, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-5, 11, 0, 0), 'byId' => 38, 'text' => '#received'],
                    ['at' => self::rel(-5, 21, 0, 0), 'byId' => 1, 'text' => '#quoted'],
                ],
            ],
            [
                'id' => 12,
                'unitId' => 44,
                'openedById' => 45,
                'kind' => 'manutencao',
                'title' => 'Bomba do reservatório com ruído anormal',
                'description' => 'Barulho metálico ao ligar, principalmente de manhã cedo.',
                'priority' => 'alta',
                'status' => 'resolvida',
                'openedAt' => self::rel(-30, 12, 0, 0),
                'dueAt' => self::rel(-29, 12, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-30, 12, 0, 0), 'byId' => 45, 'text' => '#received'],
                    ['at' => self::rel(-30, 22, 0, 0), 'byId' => 2, 'text' => '#scheduled'],
                    ['at' => self::rel(-29, 8, 0, 0), 'byId' => 2, 'text' => '#fixed'],
                    ['at' => self::rel(-29, 22, 0, 0), 'byId' => 2, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 13,
                'unitId' => 3,
                'openedById' => 4,
                'kind' => 'seguranca',
                'title' => 'Câmera do hall de entrada desalinhada',
                'description' => 'A câmera aponta para o teto desde a limpeza da última semana.',
                'priority' => 'media',
                'status' => 'aberta',
                'openedAt' => self::rel(-1, 12, 25, 43),
                'dueAt' => self::rel(2, 12, 25, 43),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-1, 12, 25, 43), 'byId' => 4, 'text' => '#received'],
                ],
            ],
            [
                'id' => 14,
                'unitId' => 10,
                'openedById' => 11,
                'kind' => 'limpeza',
                'title' => 'Corredor do 2º andar sem limpeza há dias',
                'description' => 'Poeira e marcas de sapato acumuladas desde a última sexta.',
                'priority' => 'baixa',
                'status' => 'aberta',
                'openedAt' => self::rel(-3, 14, 0, 0),
                'dueAt' => self::rel(4, 14, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-3, 14, 0, 0), 'byId' => 11, 'text' => '#received'],
                ],
            ],
            [
                'id' => 15,
                'unitId' => 18,
                'openedById' => 66,
                'kind' => 'barulho',
                'title' => 'Cachorro latindo à noite',
                'description' => 'Latidos entre meia-noite e três da manhã, aparentemente sozinho no apartamento.',
                'priority' => 'media',
                'status' => 'em-andamento',
                'openedAt' => self::rel(-7, 15, 0, 0),
                'dueAt' => self::rel(-4, 15, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-7, 15, 0, 0), 'byId' => 66, 'text' => '#received'],
                    ['at' => self::rel(-6, 1, 0, 0), 'byId' => 1, 'text' => '#waiting'],
                ],
            ],
            [
                'id' => 16,
                'unitId' => 25,
                'openedById' => 51,
                'kind' => 'manutencao',
                'title' => 'Torneira do salão de festas pingando',
                'description' => 'Pinga desde o último evento; a bucha parece gasta.',
                'priority' => 'baixa',
                'status' => 'resolvida',
                'openedAt' => self::rel(-16, 16, 0, 0),
                'dueAt' => self::rel(-9, 16, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-16, 16, 0, 0), 'byId' => 51, 'text' => '#received'],
                    ['at' => self::rel(-15, 2, 0, 0), 'byId' => 2, 'text' => '#received'],
                    ['at' => self::rel(-15, 12, 0, 0), 'byId' => 2, 'text' => '#assigned'],
                    ['at' => self::rel(-14, 2, 0, 0), 'byId' => 2, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 17,
                'unitId' => 32,
                'openedById' => 58,
                'kind' => 'outro',
                'title' => 'Encomenda entregue na unidade errada',
                'description' => 'A portaria registrou a entrega no B-402 e o pacote era do B-302.',
                'priority' => 'media',
                'status' => 'resolvida',
                'openedAt' => self::rel(-20, 9, 0, 0),
                'dueAt' => self::rel(-17, 9, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-20, 9, 0, 0), 'byId' => 58, 'text' => '#received'],
                    ['at' => self::rel(-20, 19, 0, 0), 'byId' => 1, 'text' => '#assigned'],
                    ['at' => self::rel(-19, 5, 0, 0), 'byId' => 1, 'text' => '#visited'],
                    ['at' => self::rel(-19, 19, 0, 0), 'byId' => 1, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 18,
                'unitId' => 39,
                'openedById' => 65,
                'kind' => 'seguranca',
                'title' => 'Porta corta-fogo escorada aberta',
                'description' => 'A porta do 5º andar segue escorada com um extintor.',
                'priority' => 'alta',
                'status' => 'resolvida',
                'openedAt' => self::rel(-24, 10, 0, 0),
                'dueAt' => self::rel(-23, 10, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-24, 10, 0, 0), 'byId' => 65, 'text' => '#received'],
                    ['at' => self::rel(-24, 20, 0, 0), 'byId' => 2, 'text' => '#visited'],
                    ['at' => self::rel(-23, 6, 0, 0), 'byId' => 2, 'text' => '#quoted'],
                    ['at' => self::rel(-23, 20, 0, 0), 'byId' => 2, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 19,
                'unitId' => 46,
                'openedById' => 50,
                'kind' => 'manutencao',
                'title' => 'Piso do playground soltando',
                'description' => 'Duas placas de piso emborrachado descolaram nas beiradas.',
                'priority' => 'media',
                'status' => 'aberta',
                'openedAt' => self::rel(-2, 11, 0, 0),
                'dueAt' => self::rel(1, 11, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-2, 11, 0, 0), 'byId' => 50, 'text' => '#received'],
                ],
            ],
            [
                'id' => 20,
                'unitId' => 2,
                'openedById' => 3,
                'kind' => 'limpeza',
                'title' => 'Caixa de gordura com odor forte',
                'description' => 'Cheiro chegando ao hall de serviço do bloco A no fim da tarde.',
                'priority' => 'media',
                'status' => 'em-andamento',
                'openedAt' => self::rel(0, 8, 25, 43),
                'dueAt' => self::rel(3, 8, 25, 43),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(0, 8, 25, 43), 'byId' => 3, 'text' => '#received'],
                    ['at' => self::rel(0, 18, 25, 43), 'byId' => 2, 'text' => '#scheduled'],
                ],
            ],
            [
                'id' => 21,
                'unitId' => 9,
                'openedById' => 10,
                'kind' => 'manutencao',
                'title' => 'Automatizador do portão social falhando',
                'description' => 'Precisa de duas ou três tentativas no controle para abrir.',
                'priority' => 'media',
                'status' => 'aberta',
                'openedAt' => self::rel(-5, 13, 0, 0),
                'dueAt' => self::rel(-2, 13, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-5, 13, 0, 0), 'byId' => 10, 'text' => '#received'],
                ],
            ],
            [
                'id' => 22,
                'unitId' => 16,
                'openedById' => 17,
                'kind' => 'barulho',
                'title' => 'Skate na garagem à noite',
                'description' => 'Adolescentes usando a rampa do subsolo depois das 22h.',
                'priority' => 'baixa',
                'status' => 'resolvida',
                'openedAt' => self::rel(-28, 14, 0, 0),
                'dueAt' => self::rel(-21, 14, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-28, 14, 0, 0), 'byId' => 17, 'text' => '#received'],
                    ['at' => self::rel(-27, 0, 0, 0), 'byId' => 1, 'text' => '#closed'],
                    ['at' => self::rel(-27, 10, 0, 0), 'byId' => 1, 'text' => '#waiting'],
                    ['at' => self::rel(-26, 0, 0, 0), 'byId' => 1, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 23,
                'unitId' => 23,
                'openedById' => 24,
                'kind' => 'seguranca',
                'title' => 'Cancela quebrando o braço',
                'description' => 'O braço da cancela de saída bateu no capô de um carro na terça.',
                'priority' => 'alta',
                'status' => 'em-andamento',
                'openedAt' => self::rel(0, 12, 25, 43),
                'dueAt' => self::rel(1, 12, 25, 43),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(0, 12, 25, 43), 'byId' => 24, 'text' => '#received'],
                    ['at' => self::rel(0, 18, 25, 43), 'byId' => 2, 'text' => '#waiting'],
                ],
            ],
            [
                'id' => 24,
                'unitId' => 29,
                'openedById' => 30,
                'kind' => 'outro',
                'title' => 'Solicitação de segunda via de boleto',
                'description' => 'O morador não recebeu o boleto por e-mail nesta competência.',
                'priority' => 'baixa',
                'status' => 'resolvida',
                'openedAt' => self::rel(-13, 16, 0, 0),
                'dueAt' => self::rel(-6, 16, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-13, 16, 0, 0), 'byId' => 30, 'text' => '#received'],
                    ['at' => self::rel(-12, 2, 0, 0), 'byId' => 1, 'text' => '#received'],
                    ['at' => self::rel(-12, 12, 0, 0), 'byId' => 1, 'text' => '#assigned'],
                    ['at' => self::rel(-11, 2, 0, 0), 'byId' => 1, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 25,
                'unitId' => 36,
                'openedById' => 37,
                'kind' => 'manutencao',
                'title' => 'Grelha do ralo da churrasqueira solta',
                'description' => 'A grelha se desloca ao pisar e já causou um tropeço.',
                'priority' => 'media',
                'status' => 'aberta',
                'openedAt' => self::rel(-2, 9, 0, 0),
                'dueAt' => self::rel(1, 9, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-2, 9, 0, 0), 'byId' => 37, 'text' => '#received'],
                ],
            ],
            [
                'id' => 26,
                'unitId' => 42,
                'openedById' => 43,
                'kind' => 'limpeza',
                'title' => 'Vidros da fachada do hall manchados',
                'description' => 'Marcas de chuva e poeira desde antes da última assembleia.',
                'priority' => 'baixa',
                'status' => 'em-andamento',
                'openedAt' => self::rel(-15, 10, 0, 0),
                'dueAt' => self::rel(-8, 10, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-15, 10, 0, 0), 'byId' => 43, 'text' => '#received'],
                    ['at' => self::rel(-15, 20, 0, 0), 'byId' => 2, 'text' => '#visited'],
                ],
            ],
            [
                'id' => 27,
                'unitId' => 47,
                'openedById' => 48,
                'kind' => 'seguranca',
                'title' => 'Luz de emergência da escada apagada',
                'description' => 'A luminária autônoma do 7º andar não acende no teste.',
                'priority' => 'alta',
                'status' => 'aberta',
                'openedAt' => self::rel(0, 4, 25, 43),
                'dueAt' => self::rel(1, 4, 25, 43),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(0, 4, 25, 43), 'byId' => 48, 'text' => '#received'],
                ],
            ],
            [
                'id' => 28,
                'unitId' => 6,
                'openedById' => 7,
                'kind' => 'manutencao',
                'title' => 'Rachadura no muro do jardim',
                'description' => 'Trinca vertical de uns quarenta centímetros perto do portão de serviço.',
                'priority' => 'media',
                'status' => 'aberta',
                'openedAt' => self::rel(-1, 12, 0, 0),
                'dueAt' => self::rel(2, 12, 0, 0),
                'ownerId' => 2,
                'log' => [
                    ['at' => self::rel(-1, 12, 0, 0), 'byId' => 7, 'text' => '#received'],
                ],
            ],
            [
                'id' => 29,
                'unitId' => 13,
                'openedById' => 14,
                'kind' => 'outro',
                'title' => 'Pedido de vaga extra para visitante',
                'description' => 'Solicitação de reserva de vaga rotativa para uma mudança no sábado.',
                'priority' => 'baixa',
                'status' => 'cancelada',
                'openedAt' => self::rel(-19, 13, 0, 0),
                'dueAt' => self::rel(-12, 13, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-19, 13, 0, 0), 'byId' => 14, 'text' => '#received'],
                    ['at' => self::rel(-19, 23, 0, 0), 'byId' => 1, 'text' => '#fixed'],
                    ['at' => self::rel(-18, 9, 0, 0), 'byId' => 1, 'text' => '#closed'],
                ],
            ],
            [
                'id' => 30,
                'unitId' => 20,
                'openedById' => 21,
                'kind' => 'barulho',
                'title' => 'Mudança fora do horário combinado',
                'description' => 'Caminhão descarregando às 7h de domingo, com o elevador de serviço travado.',
                'priority' => 'media',
                'status' => 'resolvida',
                'openedAt' => self::rel(-21, 14, 0, 0),
                'dueAt' => self::rel(-18, 14, 0, 0),
                'ownerId' => 1,
                'log' => [
                    ['at' => self::rel(-21, 14, 0, 0), 'byId' => 21, 'text' => '#received'],
                    ['at' => self::rel(-20, 0, 0, 0), 'byId' => 1, 'text' => '#closed'],
                    ['at' => self::rel(-20, 10, 0, 0), 'byId' => 1, 'text' => '#waiting'],
                    ['at' => self::rel(-19, 0, 0, 0), 'byId' => 1, 'text' => '#closed'],
                ],
            ],
        ];
    }

    /** Lançamentos de receita e despesa das 3 competências. */
    public static function entries(): array
    {
        if (array_key_exists('entries', self::$cache)) {
            return self::$cache['entries'];
        }
        $comp = self::competences();

        return self::$cache['entries'] = [
            ['id' => 1, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'pessoal', 'label' => 'payroll', 'amount' => 21382.16, 'at' => self::competenceDate($comp[0], 7), 'planned' => 21600],
            ['id' => 2, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'portaria', 'label' => 'security', 'amount' => 9110.71, 'at' => self::competenceDate($comp[0], 26), 'planned' => 9800],
            ['id' => 3, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'agua', 'label' => 'water', 'amount' => 7429.65, 'at' => self::competenceDate($comp[0], 10), 'planned' => 6900],
            ['id' => 4, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'limpeza', 'label' => 'cleaning', 'amount' => 5263.79, 'at' => self::competenceDate($comp[0], 5), 'planned' => 5400],
            ['id' => 5, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'energia', 'label' => 'power', 'amount' => 4302.27, 'at' => self::competenceDate($comp[0], 24), 'planned' => 4600],
            ['id' => 6, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'manutencao', 'label' => 'upkeep', 'amount' => 4350.55, 'at' => self::competenceDate($comp[0], 8), 'planned' => 4200],
            ['id' => 7, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'elevador', 'label' => 'elevator', 'amount' => 3314.79, 'at' => self::competenceDate($comp[0], 25), 'planned' => 3100],
            ['id' => 8, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'gas', 'label' => 'gas', 'amount' => 2532.43, 'at' => self::competenceDate($comp[0], 25), 'planned' => 2400],
            ['id' => 9, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'administracao', 'label' => 'management', 'amount' => 2357.67, 'at' => self::competenceDate($comp[0], 6), 'planned' => 2180],
            ['id' => 10, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'jardim', 'label' => 'garden', 'amount' => 1467.22, 'at' => self::competenceDate($comp[0], 16), 'planned' => 1350],
            ['id' => 11, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'seguro', 'label' => 'insurance', 'amount' => 983.98, 'at' => self::competenceDate($comp[0], 5), 'planned' => 890],
            ['id' => 12, 'competence' => $comp[0], 'kind' => 'despesa', 'category' => 'juridico', 'label' => 'legal', 'amount' => 722.19, 'at' => self::competenceDate($comp[0], 12), 'planned' => 750],
            ['id' => 13, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'pessoal', 'label' => 'payroll', 'amount' => 22888.61, 'at' => self::competenceDate($comp[1], 7), 'planned' => 21600],
            ['id' => 14, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'portaria', 'label' => 'security', 'amount' => 10898.68, 'at' => self::competenceDate($comp[1], 4), 'planned' => 9800],
            ['id' => 15, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'agua', 'label' => 'water', 'amount' => 6289.98, 'at' => self::competenceDate($comp[1], 19), 'planned' => 6900],
            ['id' => 16, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'limpeza', 'label' => 'cleaning', 'amount' => 5552.38, 'at' => self::competenceDate($comp[1], 12), 'planned' => 5400],
            ['id' => 17, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'energia', 'label' => 'power', 'amount' => 4690.91, 'at' => self::competenceDate($comp[1], 23), 'planned' => 4600],
            ['id' => 18, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'manutencao', 'label' => 'upkeep', 'amount' => 4036.66, 'at' => self::competenceDate($comp[1], 12), 'planned' => 4200],
            ['id' => 19, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'elevador', 'label' => 'elevator', 'amount' => 3212.05, 'at' => self::competenceDate($comp[1], 13), 'planned' => 3100],
            ['id' => 20, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'gas', 'label' => 'gas', 'amount' => 2493.52, 'at' => self::competenceDate($comp[1], 18), 'planned' => 2400],
            ['id' => 21, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'administracao', 'label' => 'management', 'amount' => 2313.35, 'at' => self::competenceDate($comp[1], 22), 'planned' => 2180],
            ['id' => 22, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'jardim', 'label' => 'garden', 'amount' => 1221.3, 'at' => self::competenceDate($comp[1], 3), 'planned' => 1350],
            ['id' => 23, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'seguro', 'label' => 'insurance', 'amount' => 985.68, 'at' => self::competenceDate($comp[1], 6), 'planned' => 890],
            ['id' => 24, 'competence' => $comp[1], 'kind' => 'despesa', 'category' => 'juridico', 'label' => 'legal', 'amount' => 676.19, 'at' => self::competenceDate($comp[1], 21), 'planned' => 750],
            ['id' => 25, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'pessoal', 'label' => 'payroll', 'amount' => 22657.11, 'at' => self::competenceDate($comp[2], 9), 'planned' => 21600],
            ['id' => 26, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'portaria', 'label' => 'security', 'amount' => 9733.15, 'at' => self::competenceDate($comp[2], 25), 'planned' => 9800],
            ['id' => 27, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'agua', 'label' => 'water', 'amount' => 7279.15, 'at' => self::competenceDate($comp[2], 13), 'planned' => 6900],
            ['id' => 28, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'limpeza', 'label' => 'cleaning', 'amount' => 5519.24, 'at' => self::competenceDate($comp[2], 9), 'planned' => 5400],
            ['id' => 29, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'energia', 'label' => 'power', 'amount' => 4571.03, 'at' => self::competenceDate($comp[2], 17), 'planned' => 4600],
            ['id' => 30, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'manutencao', 'label' => 'upkeep', 'amount' => 4587.87, 'at' => self::competenceDate($comp[2], 9), 'planned' => 4200],
            ['id' => 31, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'elevador', 'label' => 'elevator', 'amount' => 3102.15, 'at' => self::competenceDate($comp[2], 11), 'planned' => 3100],
            ['id' => 32, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'gas', 'label' => 'gas', 'amount' => 2206.54, 'at' => self::competenceDate($comp[2], 4), 'planned' => 2400],
            ['id' => 33, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'administracao', 'label' => 'management', 'amount' => 2242.95, 'at' => self::competenceDate($comp[2], 9), 'planned' => 2180],
            ['id' => 34, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'jardim', 'label' => 'garden', 'amount' => 1277.15, 'at' => self::competenceDate($comp[2], 22), 'planned' => 1350],
            ['id' => 35, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'seguro', 'label' => 'insurance', 'amount' => 969.03, 'at' => self::competenceDate($comp[2], 17), 'planned' => 890],
            ['id' => 36, 'competence' => $comp[2], 'kind' => 'despesa', 'category' => 'juridico', 'label' => 'legal', 'amount' => 764.94, 'at' => self::competenceDate($comp[2], 9), 'planned' => 750],
            ['id' => 37, 'competence' => $comp[0], 'kind' => 'receita', 'category' => 'cotas', 'label' => 'quotas', 'amount' => 73261.99, 'at' => self::competenceDate($comp[0], 15), 'planned' => 73261.99],
            ['id' => 38, 'competence' => $comp[0], 'kind' => 'receita', 'category' => 'reservas', 'label' => 'bookingFees', 'amount' => 0, 'at' => self::competenceDate($comp[0], 20), 'planned' => 540],
            ['id' => 39, 'competence' => $comp[0], 'kind' => 'receita', 'category' => 'multas', 'label' => 'penalties', 'amount' => 229.83, 'at' => self::competenceDate($comp[0], 22), 'planned' => 260],
            ['id' => 40, 'competence' => $comp[0], 'kind' => 'receita', 'category' => 'rendimento', 'label' => 'fundYield', 'amount' => 362.2, 'at' => self::competenceDate($comp[0], 28), 'planned' => 420],
            ['id' => 41, 'competence' => $comp[1], 'kind' => 'receita', 'category' => 'cotas', 'label' => 'quotas', 'amount' => 86019.73, 'at' => self::competenceDate($comp[1], 15), 'planned' => 97088.48],
            ['id' => 42, 'competence' => $comp[1], 'kind' => 'receita', 'category' => 'reservas', 'label' => 'bookingFees', 'amount' => 0, 'at' => self::competenceDate($comp[1], 20), 'planned' => 540],
            ['id' => 43, 'competence' => $comp[1], 'kind' => 'receita', 'category' => 'multas', 'label' => 'penalties', 'amount' => 101.57, 'at' => self::competenceDate($comp[1], 22), 'planned' => 260],
            ['id' => 44, 'competence' => $comp[1], 'kind' => 'receita', 'category' => 'rendimento', 'label' => 'fundYield', 'amount' => 390.26, 'at' => self::competenceDate($comp[1], 28), 'planned' => 420],
            ['id' => 45, 'competence' => $comp[2], 'kind' => 'receita', 'category' => 'cotas', 'label' => 'quotas', 'amount' => 20366.42, 'at' => self::competenceDate($comp[2], 15), 'planned' => 96671.34],
            ['id' => 46, 'competence' => $comp[2], 'kind' => 'receita', 'category' => 'reservas', 'label' => 'bookingFees', 'amount' => 1170, 'at' => self::competenceDate($comp[2], 20), 'planned' => 540],
            ['id' => 47, 'competence' => $comp[2], 'kind' => 'receita', 'category' => 'multas', 'label' => 'penalties', 'amount' => 70.71, 'at' => self::competenceDate($comp[2], 22), 'planned' => 260],
            ['id' => 48, 'competence' => $comp[2], 'kind' => 'receita', 'category' => 'rendimento', 'label' => 'fundYield', 'amount' => 391.5, 'at' => self::competenceDate($comp[2], 28), 'planned' => 420],
        ];
    }

    /** Os 12 avisos por categoria, mais recentes primeiro na consulta. */
    public static function notices(): array
    {
        return self::$cache['notices'] ??= [
            ['id' => 1, 'title' => 'Limpeza dos reservatórios na quinta-feira', 'body' => 'A água será interrompida das 8h às 14h para a limpeza semestral dos reservatórios. Guarde água para o consumo do período e evite ligar a máquina de lavar nesse intervalo.', 'category' => 'manutencao', 'at' => self::rel(-2, 9, 0, 0), 'attachment' => 'cronograma-limpeza-reservatorios.pdf'],
            ['id' => 2, 'title' => 'Nova portaria remota entra em operação no período noturno', 'body' => 'A partir do dia 1º, o acesso entre 22h e 6h passa a ser feito por clausura com identificação remota. Cadastre a biometria com o zelador antes da virada.', 'category' => 'seguranca', 'at' => self::rel(-4, 14, 0, 0), 'attachment' => null],
            ['id' => 3, 'title' => 'Festa junina do condomínio no salão e na quadra', 'body' => 'Confirmação de presença com o conselho até o dia 20. Cada unidade pode levar dois convidados, e a quadra ficará reservada das 16h às 22h.', 'category' => 'evento', 'at' => self::rel(-6, 11, 0, 0), 'attachment' => 'convite-festa-junina.pdf'],
            ['id' => 4, 'title' => 'Obra da fachada começa pelo bloco A', 'body' => 'A montagem do balancim ocupa duas vagas do estacionamento descoberto por seis semanas. As unidades afetadas foram avisadas individualmente.', 'category' => 'manutencao', 'at' => self::rel(-9, 10, 0, 0), 'attachment' => 'cronograma-fachada.pdf'],
            ['id' => 5, 'title' => 'Troca das fechaduras do salão e da churrasqueira', 'body' => 'As chaves antigas deixam de funcionar no dia 15. A retirada da nova chave é feita na portaria mediante assinatura do responsável pela unidade.', 'category' => 'seguranca', 'at' => self::rel(-12, 16, 0, 0), 'attachment' => null],
            ['id' => 6, 'title' => 'Coleta seletiva passa a ser às terças e sextas', 'body' => 'O contêiner azul sai do subsolo às 7h nesses dias. Recicláveis molhados contaminam o lote inteiro, então escorra antes de descartar.', 'category' => 'geral', 'at' => self::rel(-15, 8, 0, 0), 'attachment' => null],
            ['id' => 7, 'title' => 'Manutenção preventiva dos elevadores', 'body' => 'Cada elevador ficará parado por meio período. O cronograma detalhado está afixado nos halls e anexado a este comunicado.', 'category' => 'manutencao', 'at' => self::rel(-18, 9, 0, 0), 'attachment' => 'preventiva-elevadores.pdf'],
            ['id' => 8, 'title' => 'Aula aberta de ginástica na quadra aos sábados', 'body' => 'Turma das 9h às 10h, com vagas limitadas por ordem de inscrição na portaria. A atividade é gratuita para moradores.', 'category' => 'evento', 'at' => self::rel(-21, 15, 0, 0), 'attachment' => null],
            ['id' => 9, 'title' => 'Regras de circulação de animais nas áreas comuns', 'body' => 'Cães devem circular com guia curta e focinheira quando exigido pelo porte. O elevador de serviço é o caminho recomendado nos horários de pico.', 'category' => 'geral', 'at' => self::rel(-25, 13, 0, 0), 'attachment' => 'regimento-animais.pdf'],
            ['id' => 10, 'title' => 'Simulado de evacuação com a brigada', 'body' => 'O alarme será acionado às 10h. A participação é voluntária, mas recomendada para quem nunca fez o percurso até o ponto de encontro.', 'category' => 'seguranca', 'at' => self::rel(-29, 10, 0, 0), 'attachment' => null],
            ['id' => 11, 'title' => 'Piscina fechada para tratamento de água', 'body' => 'Fechada por 48 horas para correção de pH e troca do elemento filtrante. A área do deck segue liberada para uso.', 'category' => 'manutencao', 'at' => self::rel(-33, 12, 0, 0), 'attachment' => null],
            ['id' => 12, 'title' => 'Prestação de contas do trimestre disponível', 'body' => 'O balancete consolidado está na área de documentos e ficará afixado no hall por trinta dias. Dúvidas podem ser encaminhadas ao conselho fiscal.', 'category' => 'geral', 'at' => self::rel(-37, 17, 0, 0), 'attachment' => 'balancete-trimestral.pdf'],
        ];
    }

    /** Documentos abertos para leitura: convenção, regimento, atas e balancetes. */
    public static function documents(): array
    {
        return self::$cache['documents'] ??= [
            ['id' => 1, 'slug' => 'convencao', 'category' => 'convencao', 'at' => self::rel(-1180, 10, 0, 0), 'pages' => 34, 'sizeKb' => 812],
            ['id' => 2, 'slug' => 'regimento', 'category' => 'regimento', 'at' => self::rel(-410, 10, 0, 0), 'pages' => 22, 'sizeKb' => 546],
            ['id' => 3, 'slug' => 'ataOrdinaria', 'category' => 'ata', 'at' => self::rel(-44, 21, 0, 0), 'pages' => 6, 'sizeKb' => 214],
            ['id' => 4, 'slug' => 'ataAnterior', 'category' => 'ata', 'at' => self::rel(-409, 21, 0, 0), 'pages' => 8, 'sizeKb' => 268],
            ['id' => 5, 'slug' => 'balanceteAtual', 'category' => 'balancete', 'at' => self::rel(-20, 11, 0, 0), 'pages' => 12, 'sizeKb' => 388],
            ['id' => 6, 'slug' => 'balanceteAnterior', 'category' => 'balancete', 'at' => self::rel(-50, 11, 0, 0), 'pages' => 12, 'sizeKb' => 376],
            ['id' => 7, 'slug' => 'orcamento', 'category' => 'balancete', 'at' => self::rel(-60, 11, 0, 0), 'pages' => 9, 'sizeKb' => 296],
            ['id' => 8, 'slug' => 'laudoFachada', 'category' => 'balancete', 'at' => self::rel(-88, 11, 0, 0), 'pages' => 18, 'sizeKb' => 1240],
        ];
    }
}
