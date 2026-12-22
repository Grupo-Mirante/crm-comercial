<?php

declare(strict_types=1);

namespace App\Services\Precos;

/**
 * Leitura em fluxo de .xlsx (XMLReader direto no zip), para planilhas grandes como a lista nacional de preços da Globo
 * (~54 mil linhas × 16 colunas), que no PhpSpreadsheet passariam de centenas de MB de memória.
 * Devolve valores crus: texto, número (datas como número de série do Excel) ou o último valor calculado das fórmulas.
 */
final class XlsxFluxo
{
    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /** @return array<string,string>|null título da aba → caminho do XML no zip (null se não for um xlsx legível) */
    public static function abas(string $path): ?array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            return null;
        }
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $zip->close();
        if ($wb === false || $rels === false) {
            return null;
        }
        $alvos = [];
        $r = self::xml($rels);
        if ($r === null) {
            return null;
        }
        foreach ($r->getElementsByTagName('Relationship') as $rel) {
            $alvo = ltrim((string) $rel->getAttribute('Target'), '/');
            $alvos[(string) $rel->getAttribute('Id')] = str_starts_with($alvo, 'xl/') ? $alvo : 'xl/' . $alvo;
        }
        $w = self::xml($wb);
        if ($w === null) {
            return null;
        }
        $out = [];
        foreach ($w->getElementsByTagName('sheet') as $s) {
            $id = (string) $s->getAttributeNS(self::NS_REL, 'id');
            if (isset($alvos[$id])) {
                $out[(string) $s->getAttribute('name')] = $alvos[$id];
            }
        }
        return $out ?: null;
    }

    /** @return \Generator<int,list<mixed>> linha (índice 0 = linha 1 do Excel) → valores por coluna (índice 0 = coluna A) */
    public static function linhas(string $path, string $arquivo): \Generator
    {
        $textos = self::textosCompartilhados($path);
        $x = new \XMLReader();
        if (!@$x->open('zip://' . $path . '#' . $arquivo, null, LIBXML_NONET | LIBXML_COMPACT)) {
            return;
        }
        $linha = null;
        $num = 0;
        $col = 0;
        $tipo = '';
        $valor = null;
        while (@$x->read()) {
            if ($x->nodeType === \XMLReader::ELEMENT) {
                switch ($x->localName) {
                    case 'row':
                        $num = (int) $x->getAttribute('r') ?: $num + 1;
                        $linha = [];
                        $col = 0;
                        if ($x->isEmptyElement) {
                            yield $num - 1 => [];
                            $linha = null;
                        }
                        break;
                    case 'c':
                        $ref = (string) $x->getAttribute('r');
                        $col = $ref !== '' ? self::coluna($ref) : $col + 1;
                        $tipo = (string) $x->getAttribute('t');
                        $valor = null;
                        if ($x->isEmptyElement && $linha !== null) {
                            $linha[$col - 1] = null;
                        }
                        break;
                    case 'v':
                        $v = $x->readString();
                        $valor = match ($tipo) {
                            's' => $textos[(int) $v] ?? '',
                            'b' => $v === '1',
                            'str', 'e' => $v,
                            default => is_numeric($v) ? $v + 0 : $v,
                        };
                        break;
                    case 'is':
                        $valor = trim($x->readString());
                        break;
                }
            } elseif ($x->nodeType === \XMLReader::END_ELEMENT) {
                if ($x->localName === 'c' && $linha !== null) {
                    $linha[$col - 1] = $valor;
                } elseif ($x->localName === 'row' && $linha !== null) {
                    $max = $linha ? max(array_keys($linha)) : -1;
                    $cheia = [];
                    for ($i = 0; $i <= $max; $i++) {
                        $cheia[] = $linha[$i] ?? null;
                    }
                    yield $num - 1 => $cheia;
                    $linha = null;
                }
            }
        }
        $x->close();
    }

    private static function coluna(string $ref): int
    {
        $n = 0;
        foreach (str_split(preg_replace('/\d+/', '', strtoupper($ref)) ?? '') as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return max(1, $n);
    }

    /** @return list<string> */
    private static function textosCompartilhados(string $path): array
    {
        $out = [];
        $x = new \XMLReader();
        if (!@$x->open('zip://' . $path . '#xl/sharedStrings.xml', null, LIBXML_NONET | LIBXML_COMPACT)) {
            return [];
        }
        while (@$x->read()) {
            if ($x->nodeType === \XMLReader::ELEMENT && $x->localName === 'si') {
                $out[] = $x->readString(); // junta os trechos com formatação (rich text) e ignora fonética no fim
            }
        }
        $x->close();
        return $out;
    }

    private static function xml(string $conteudo): ?\DOMDocument
    {
        $d = new \DOMDocument();
        return @$d->loadXML($conteudo, LIBXML_NONET) ? $d : null;
    }
}
