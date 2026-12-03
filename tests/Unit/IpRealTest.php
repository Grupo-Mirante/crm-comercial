<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\Request;
use PHPUnit\Framework\TestCase;

/** IP real atrás da GoCache: o X-Forwarded-For só vale quando a conexão vem de um proxy confiável. */
final class IpRealTest extends TestCase
{
    private static function req(array $server): Request
    {
        return new Request('GET', '/', [], [], [], $server + ['REQUEST_METHOD' => 'GET']);
    }

    public function testFaixasDaGoCacheEstaoNaListaPadrao(): void
    {
        self::assertTrue(Request::ipNaLista('38.224.134.12', Config::get('app.trusted_proxies')));
        self::assertFalse(Request::ipNaLista('8.8.8.8', Config::get('app.trusted_proxies')));
    }

    public function testAtrasDaGoCacheUsaOIpDoVisitante(): void
    {
        $r = self::req(['REMOTE_ADDR' => '38.224.134.12', 'HTTP_X_FORWARDED_FOR' => '177.10.20.30']);
        self::assertSame('177.10.20.30', $r->ip());
    }

    public function testIgnoraIpForjadoAntesDoQueAGoCacheAcrescentou(): void
    {
        // O visitante mandou "1.2.3.4" no cabeçalho; a GoCache acrescenta o IP real no fim.
        $r = self::req(['REMOTE_ADDR' => '38.224.134.12', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4, 177.10.20.30']);
        self::assertSame('177.10.20.30', $r->ip());
    }

    public function testPulaProxiesConfiaveisNaCadeia(): void
    {
        $r = self::req(['REMOTE_ADDR' => '38.224.134.12', 'HTTP_X_FORWARDED_FOR' => '177.10.20.30, 170.82.175.9']);
        self::assertSame('177.10.20.30', $r->ip());
    }

    public function testConexaoDiretaIgnoraOCabecalho(): void
    {
        $r = self::req(['REMOTE_ADDR' => '200.1.2.3', 'HTTP_X_FORWARDED_FOR' => '9.9.9.9']);
        self::assertSame('200.1.2.3', $r->ip(), 'quem não é proxy não escolhe o próprio IP');
    }

    public function testCabecalhoInvalidoOuAusenteFicaComOIpDoProxy(): void
    {
        self::assertSame('38.224.134.12', self::req(['REMOTE_ADDR' => '38.224.134.12'])->ip());
        self::assertSame('38.224.134.12', self::req(['REMOTE_ADDR' => '38.224.134.12', 'HTTP_X_FORWARDED_FOR' => 'lixo'])->ip());
    }

    public function testCidrEIpv6(): void
    {
        self::assertTrue(Request::ipNaLista('187.16.245.199', ['187.16.245.192/29']));
        self::assertFalse(Request::ipNaLista('187.16.245.200', ['187.16.245.192/29']));
        self::assertTrue(Request::ipNaLista('2001:db8::1', ['2001:db8::/32']));
        self::assertFalse(Request::ipNaLista('2001:db9::1', ['2001:db8::/32']));
        self::assertFalse(Request::ipNaLista('10.0.0.1', ['2001:db8::/32']));
    }
}
