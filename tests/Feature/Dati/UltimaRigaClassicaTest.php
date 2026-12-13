<?php

use App\Dati\UltimaRigaClassica;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    $this->db = DB::connection('dropediarete');
    $this->misura = fn (int $id, ?string $giorno, string $ora) => $this->db->table('DatiStazioniDrop')->insert([
        'IdStazione' => $id, 'data' => $giorno === null ? null : $giorno.' 00:00:00', 'ora' => $ora, 'rad_sol' => '0', 'TAttu' => '1',
    ]);
});

it('prende l\'ora più recente del giorno più recente, non l\'ora più alta in assoluto', function () {
    ($this->misura)(6, '2026-12-11', '23:55:00');
    ($this->misura)(6, '2026-12-12', '00:05:00');
    ($this->misura)(6, '2026-12-12', '07:40:00');
    ($this->misura)(6, '2026-12-12', '07:35:00');
    ($this->misura)(7, '2026-12-13', '09:00:00'); // altra stazione

    $r = UltimaRigaClassica::trova($this->db, 'DatiStazioniDrop', 6, ['data', 'ora']);

    expect(substr((string) $r->data, 0, 10))->toBe('2026-12-12')->and($r->ora)->toBe('07:40:00');
});

it('restituisce null se la stazione non ha righe', function () {
    expect(UltimaRigaClassica::trova($this->db, 'DatiStazioniDrop', 99))->toBeNull();
});

it('restituisce comunque una riga se la stazione ha solo righe senza data', function () {
    ($this->misura)(8, null, '10:00:00');

    $r = UltimaRigaClassica::trova($this->db, 'DatiStazioniDrop', 8);

    expect($r)->not->toBeNull()->and($r->data)->toBeNull();
});
