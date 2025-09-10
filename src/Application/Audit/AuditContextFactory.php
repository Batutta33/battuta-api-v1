<?php
namespace Battuta\Api\Application\Audit;

/**
 * Factory para montar contextos padronizados de auditoria (em array),
 * que serão serializados em JSON pelo AuditService.
 */
final class AuditContextFactory
{
    /**
     * Contexto baseado em variáveis de ambiente/servidor HTTP.
     *
     * @param string      $endpoint Caminho do endpoint (ex.: /v1/auth/login.php)
     * @param string|null $login    Identificador de login (quando aplicável)
     * @param array       $extra    Campos extras para enriquecer o contexto
     */
    public static function http(array $extra = []): array
    {
        $did = $_SERVER['HTTP_X_DEVICE']         ?? null;
        $ua  = $_SERVER['HTTP_USER_AGENT']       ?? null;
        $ipf = $_SERVER['HTTP_X_FORWARDED_FOR']  ?? null;
        $ip  = $_SERVER['REMOTE_ADDR']           ?? null;
        $rid = $_SERVER['HTTP_X_REQUEST_ID']     ?? null;

        if ($did !== null) { $ctx['device_uuid'] = $did; }
        if ($ua !== null)  { $ctx['user_agent'] = $ua; }
        if ($ipf !== null) { $ctx['user_ip_forwarded_for'] = $ipf; }
        if ($ip !== null)  { $ctx['user_ip'] = $ip; }
        if ($rid !== null) { $ctx['request_id'] = $rid; }

        // Merge de extras por cima (permite sobrescrever)
        foreach ($extra as $k => $v) {
            $ctx[$k] = $v;
        }

        return $ctx;
    }
}
