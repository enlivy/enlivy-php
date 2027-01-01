<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\DownloadedFile;
use Enlivy\Util\RequestOptions;

/**
 * @internal
 *
 * @template TParams of array<string, mixed> The fields, which each service states on its `@use`
 */
trait HasDownload
{
    /**
     * @param TParams $params
     */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, static::RESOURCE . "/{$this->segment($id)}/download"), $params, $opts);
    }
}
