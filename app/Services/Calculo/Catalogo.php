<?php

declare(strict_types=1);

namespace App\Services\Calculo;

use App\Core\Database;
use App\Services\Precos\PrecosVigencia;

/**
 * Catálogo comercial de um veículo (tabelas, programas, formatos, preços, esquemas e audiência), lido do MySQL.
 * Substitui os blocos DATA, PROG e DIG que ficavam no JavaScript do Gerador original.
 */
class Catalogo
{
    /** @var array<int,array<string,mixed>> */
    private array $veiculos = [];
    /** @var array<string,array<string,array<string,mixed>>> programas por "veiculo|ano" e sigla */
    private array $programas = [];
    /** @var array<string,array<string,array<string,mixed>>> */
    private array $formatos = [];
    /** @var array<int,float>|null */
    private ?array $indices = null;
    /** Data da venda (emissão da PI) que define os preços vigentes (migration 008); null = hoje. */
    private ?string $dataPrecos = null;

    /**
     * Preços vigentes numa data: o preço vale pela data da venda (emissão), mesmo que a veiculação seja depois.
     * Sem data (ou data inválida), vale a tabela de hoje.
     */
    public function usarPrecosDe(?string $data): static
    {
        $data = $data && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) ? $data : null;
        if ($data !== $this->dataPrecos) {
            $this->dataPrecos = $data;
            $this->programas = [];
            $this->formatos = [];
        }
        return $this;
    }

    public function dataPrecos(): string
    {
        return $this->dataPrecos ?? date('Y-m-d');
    }

    /** @return array<string,mixed>|null */
    public function veiculo(int $id): ?array
    {
        if (!isset($this->veiculos[$id])) {
            $v = Database::first(
                'SELECT v.*, e.nome_curto AS empresa_nome, e.razao_social AS empresa_razao, e.cnpj AS empresa_cnpj, e.endereco AS empresa_endereco,
                        e.telefone AS empresa_telefone, e.inscricao_municipal AS empresa_im, e.dados_bancarios AS empresa_banco
                   FROM veiculos v JOIN empresas e ON e.id = v.empresa_id WHERE v.id = ?',
                [$id]
            );
            if (!$v) {
                return null;
            }
            $v['isTV'] = $v['tipo'] === 'TV';
            $v['tabelas'] = Database::all('SELECT id, codigo, descricao, cidade, ano_vigencia, sem_tabela FROM tabelas_precos WHERE veiculo_id = ? AND ativo = 1 ORDER BY ano_vigencia DESC, ordem', [$id]);
            $this->veiculos[$id] = $v;
        }
        return $this->veiculos[$id];
    }

    /** Ano de tabela vigente para a data (o maior ano cadastrado que não passa do ano da data). */
    public function anoTabela(int $veiculoId, ?string $data): int
    {
        $v = $this->veiculo($veiculoId);
        $anos = array_unique(array_map(fn ($t) => (int) $t['ano_vigencia'], $v['tabelas'] ?? []));
        rsort($anos);
        $ref = $data && preg_match('/^\d{4}/', $data) ? (int) substr($data, 0, 4) : (int) date('Y');
        foreach ($anos as $a) {
            if ($a <= $ref) {
                return $a;
            }
        }
        return $anos ? (int) end($anos) : $ref;
    }

    /** @return list<array<string,mixed>> tabelas/praças do ano */
    public function tabelas(int $veiculoId, int $ano): array
    {
        $v = $this->veiculo($veiculoId);
        return array_values(array_filter($v['tabelas'] ?? [], fn ($t) => (int) $t['ano_vigencia'] === $ano));
    }

    /** @return array<string,mixed>|null */
    public function tabela(int $veiculoId, int $ano, string $codigo): ?array
    {
        foreach ($this->tabelas($veiculoId, $ano) as $t) {
            if ($t['codigo'] === $codigo) {
                return $t;
            }
        }
        return null;
    }

    public function indiceDuracao(int $duracao): ?float
    {
        if ($this->indices === null) {
            $this->indices = [];
            foreach (Database::all('SELECT duracao_seg, indice FROM indices_duracao') as $r) {
                $this->indices[(int) $r['duracao_seg']] = (float) $r['indice'];
            }
        }
        return $this->indices[$duracao] ?? null;
    }

    /** @return list<int> */
    public function duracoes(): array
    {
        $this->indiceDuracao(30);
        $d = array_keys($this->indices ?? []);
        sort($d);
        return $d;
    }

    /** Sigla do texto "HORA — Hora Um" → "HORA" (como up() do Gerador). */
    public static function sigla(mixed $texto): string
    {
        $s = (string) ($texto ?? '');
        $p = mb_strpos($s, '—');
        if ($p !== false) {
            $s = mb_substr($s, 0, $p);
        }
        return mb_strtoupper(trim($s));
    }

    /** @return array<string,array<string,mixed>> programas do veículo (chave = sigla) com preços do ano */
    public function programas(int $veiculoId, int $ano): array
    {
        $k = $veiculoId . '|' . $ano;
        if (!isset($this->programas[$k])) {
            $lista = [];
            foreach (Database::all('SELECT * FROM programas WHERE veiculo_id = ? AND ativo = 1 ORDER BY nome', [$veiculoId]) as $p) {
                $p['dias'] = DiasExibicao::daMascara($p['dias_mascara'] !== null ? (int) $p['dias_mascara'] : null);
                $p['t'] = [];
                $p['r'] = [];
                $p['p'] = [];
                $p['e'] = null;
                $p['v'] = [];
                $p['g'] = [];
                $p['i'] = [];
                $lista[(int) $p['id']] = $p;
            }
            if ($lista) {
                [$in, $params] = Database::in(array_keys($lista));
                $params['ano'] = $ano;
                $linhasPreco = Database::all(
                    "SELECT pm.tabela_preco_id, pm.programa_id, pm.formato_id, pm.tipo, pm.duracao_seg, pm.valor, t.codigo FROM precos_midia pm
                       JOIN tabelas_precos t ON t.id = pm.tabela_preco_id WHERE pm.programa_id IN {$in} AND t.ano_vigencia = :ano AND t.ativo = 1",
                    $params
                );
                $codigos = array_column($this->tabelas($veiculoId, $ano), 'codigo', 'id');
                $linhasPreco = PrecosVigencia::aplicar(
                    $linhasPreco,
                    array_keys($codigos),
                    $this->dataPrecos(),
                    fn (array $v) => $v['programa_id'] !== null && isset($lista[(int) $v['programa_id']]),
                    fn (array $l) => ['codigo' => $codigos[(int) $l['tabela_preco_id']]]
                );
                foreach ($linhasPreco as $r) {
                    $pid = (int) $r['programa_id'];
                    $v = (float) $r['valor'];
                    match ($r['tipo']) {
                        'base_30s' => $lista[$pid]['t'][$r['codigo']] = $v,
                        'duracao' => $lista[$pid]['r'][$r['duracao_seg'] . $r['codigo']] = $v,
                        // rádio: cota única por verba (duracao_seg vazio) · TV: cota por vinheta (3", 5", 7", 10") e praça
                        'cota_patrocinio' => $r['duracao_seg'] === null
                            ? $lista[$pid]['p'][$r['codigo']] = $v
                            : $lista[$pid]['v'][$r['codigo']][(int) $r['duracao_seg']] = $v,
                        default => null,
                    };
                }
                [$in2, $p2] = Database::in(array_keys($lista));
                foreach (Database::all("SELECT * FROM programa_esquemas WHERE programa_id IN {$in2}", $p2) as $r) {
                    $lista[(int) $r['programa_id']]['e'] = [(int) $r['ins_30'], (int) $r['ins_60'], (int) $r['vinheta'], (int) $r['flash'], (int) $r['testemunhal'], (int) $r['entrevista']];
                }
                [$in3, $p3] = Database::in(array_keys($lista));
                $p3['ano'] = $ano;
                foreach (Database::all(
                    "SELECT a.programa_id, a.grp, a.impactos, t.codigo FROM programa_audiencia a JOIN tabelas_precos t ON t.id = a.tabela_preco_id
                      WHERE a.programa_id IN {$in3} AND t.ano_vigencia = :ano",
                    $p3
                ) as $r) {
                    $lista[(int) $r['programa_id']]['g'][$r['codigo']] = (float) $r['grp'];
                    $lista[(int) $r['programa_id']]['i'][$r['codigo']] = (int) $r['impactos'];
                }
            }
            $porSigla = [];
            foreach ($lista as $p) {
                foreach ($p['v'] as &$vin) {
                    ksort($vin);
                }
                unset($vin);
                $porSigla[mb_strtoupper((string) $p['sigla'])] = $p;
            }
            $this->programas[$k] = $porSigla;
        }
        return $this->programas[$k];
    }

    /** Plano de patrocínio de TV (sigla PAT.xxx, ou só com cota por vinheta e nenhum preço de inserção). */
    public static function soPatrocinio(array $p): bool
    {
        return str_starts_with(mb_strtoupper((string) $p['sigla']), 'PAT.') || (!empty($p['v']) && !$p['t'] && !$p['r']);
    }

    /** @return array<string,mixed>|null */
    public function programa(int $veiculoId, int $ano, mixed $texto): ?array
    {
        $s = self::sigla($texto);
        return $s === '' ? null : ($this->programas($veiculoId, $ano)[$s] ?? null);
    }

    /** @return array<string,array<string,mixed>> formatos digitais e de publicidade legal (chave = sigla) */
    public function formatos(int $veiculoId, int $ano): array
    {
        $k = $veiculoId . '|' . $ano;
        if (!isset($this->formatos[$k])) {
            $lista = [];
            $formatos = Database::all('SELECT f.* FROM formatos_midia f WHERE f.veiculo_id = ? AND f.ativo = 1 ORDER BY f.nome', [$veiculoId]);
            // preço unitário da primeira tabela (por ordem) do ano que tem preço vigente na data da venda
            $tabelas = Database::all('SELECT t.id, t.ordem FROM tabelas_precos t WHERE t.veiculo_id = ? AND t.ano_vigencia = ? AND t.ativo = 1 ORDER BY t.ordem, t.id', [$veiculoId, $ano]);
            $ordem = array_flip(array_map('intval', array_column($tabelas, 'id')));
            $precos = [];
            if ($formatos && $tabelas) {
                [$in, $params] = Database::in(array_keys($ordem));
                $ids = array_flip(array_map('intval', array_column($formatos, 'id')));
                $linhas = PrecosVigencia::aplicar(
                    Database::all("SELECT pm.tabela_preco_id, pm.programa_id, pm.formato_id, pm.tipo, pm.duracao_seg, pm.valor FROM precos_midia pm
                                    WHERE pm.tabela_preco_id IN {$in} AND pm.formato_id IS NOT NULL AND pm.tipo = 'unitario'", $params),
                    array_keys($ordem),
                    $this->dataPrecos(),
                    fn (array $v) => $v['formato_id'] !== null && $v['tipo'] === 'unitario' && isset($ids[(int) $v['formato_id']]),
                    fn (array $l) => []
                );
                usort($linhas, fn ($a, $b) => $ordem[(int) $a['tabela_preco_id']] <=> $ordem[(int) $b['tabela_preco_id']]);
                foreach ($linhas as $l) {
                    $precos[(int) $l['formato_id']] ??= (float) $l['valor'];
                }
            }
            foreach ($formatos as $f) {
                $f['preco'] = $precos[(int) $f['id']] ?? null;
                $lista[mb_strtoupper((string) $f['sigla'])] = $f;
            }
            $this->formatos[$k] = $lista;
        }
        return $this->formatos[$k];
    }

    /**
     * @param 'digital'|'publicidade_legal' $tipo
     * @return array<string,mixed>|null
     */
    public function formato(int $veiculoId, int $ano, mixed $texto, string $tipo): ?array
    {
        $s = self::sigla($texto);
        if ($s === '') {
            return null;
        }
        $f = $this->formatos($veiculoId, $ano)[$s] ?? null;
        if ($f === null) {
            return null;
        }
        $legal = (int) $f['publicidade_legal'] === 1;
        return ($tipo === 'publicidade_legal') === $legal ? $f : null;
    }

    /**
     * RN-11 — aceita a sigla ou o nome do programa/formato: nome exato, ou parte do nome (com 4+ letras) quando só um combina.
     * @param 'ins'|'pat'|'dig'|'avi' $bloco
     */
    public function resolverSigla(int $veiculoId, int $ano, string $bloco, string $texto): string
    {
        $s = self::sigla($texto);
        $isFormato = $bloco === 'dig' || $bloco === 'avi';
        if ($isFormato) {
            $lista = array_filter($this->formatos($veiculoId, $ano), fn ($f) => ((int) $f['publicidade_legal'] === 1) === ($bloco === 'avi'));
        } else {
            // patrocínio de TV (PAT.xxx) só entra no bloco de patrocínio; na grade de inserções ficam os programas
            $lista = array_filter($this->programas($veiculoId, $ano), fn ($p) => ($bloco === 'pat') === self::soPatrocinio($p) || ($bloco === 'pat' && ($p['e'] || $p['p'])));
        }
        if (isset($lista[$s])) {
            return $s;
        }
        $n = normaliza($texto);
        foreach ($lista as $sig => $item) {
            if (normaliza((string) $item['nome']) === $n) {
                return (string) $sig;
            }
        }
        if (mb_strlen($n) >= 4) {
            $hits = array_keys(array_filter($lista, fn ($item) => str_contains(normaliza((string) $item['nome']), $n)));
            if (count($hits) === 1) {
                return (string) $hits[0];
            }
        }
        return $s;
    }

    /**
     * Peças exigidas pelos formatos digitais (migration 004), para o gerador mostrar o que pedir ao cliente.
     * @param list<int> $formatoIds
     * @return list<array<string,mixed>>
     */
    public function pecas(array $formatoIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $formatoIds))));
        if (!$ids) {
            return [];
        }
        return Database::all(
            'SELECT fp.*, f.sigla, f.nome AS formato FROM formato_pecas fp JOIN formatos_midia f ON f.id = fp.formato_id
              WHERE fp.formato_id IN (' . implode(',', $ids) . ') ORDER BY f.sigla, fp.ordem'
        );
    }
}
