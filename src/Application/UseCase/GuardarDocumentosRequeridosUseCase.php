<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Application\DTO\GuardarDocumentosRequeridosInput;
use App\Domain\Entity\FaseDocumentoTramite;
use App\Domain\Entity\TipoDocumentoRequerido;
use App\Domain\Entity\TramiteDocumentoRequerido;
use App\Domain\Repository\TramiteDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\TramiteRepositoryInterface;
use App\Domain\ValueObject\TramiteDocumentoRequeridoId;
use App\Domain\ValueObject\TramiteId;

final class GuardarDocumentosRequeridosUseCase
{
    /** Formato de entrega en plataformas; los uploads se convierten a PDF en runtime. */
    private const FORMATO_ENTREGA = ['pdf'];
    private const MIN_IMAGENES_CONJUNTO = 1;
    private const MAX_IMAGENES_CONJUNTO = 100;

    public function __construct(
        private TramiteDocumentoRequeridoRepositoryInterface $repository,
        private TramiteRepositoryInterface $tramiteRepository,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function __invoke(GuardarDocumentosRequeridosInput $input): array
    {
        $tramiteId = new TramiteId($input->tramiteId);
        if (null === $this->tramiteRepository->findById($tramiteId)) {
            throw new \InvalidArgumentException('Trámite no encontrado.');
        }

        $documentos = $this->validateDocumentos($tramiteId, $input->documentos);
        $this->repository->replaceForTramite($tramiteId, $documentos);

        return array_map($this->serializeDocumento(...), $documentos);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDocumento(TramiteDocumentoRequerido $doc): array
    {
        return [
            'id' => $doc->id()->value(),
            'fase' => $doc->fase()->value,
            'nombre' => $doc->nombre(),
            'descripcion' => $doc->descripcion(),
            'activoPorDefecto' => $doc->activoPorDefecto(),
            'tipo' => $doc->tipo()->value,
            'maxImagenes' => $doc->maxImagenes(),
            'orden' => $doc->orden(),
            'formatoEntrega' => 'pdf',
        ];
    }

    /**
     * @param list<array<string, mixed>> $raw
     *
     * @return list<TramiteDocumentoRequerido>
     */
    private function validateDocumentos(TramiteId $tramiteId, array $raw): array
    {
        $documentos = [];

        foreach ($raw as $index => $item) {
            if (!is_array($item)) {
                throw new \InvalidArgumentException(sprintf('Documento %d no válido.', $index));
            }

            $nombre = trim((string) ($item['nombre'] ?? ''));
            if ('' === $nombre) {
                throw new \InvalidArgumentException(sprintf('El documento %d debe tener nombre.', $index));
            }

            $fase = FaseDocumentoTramite::fromValue($item['fase'] ?? FaseDocumentoTramite::DocumentosCliente->value);

            $tipo = TipoDocumentoRequerido::fromString((string) ($item['tipo'] ?? 'individual'));
            $maxImagenes = $this->resolveMaxImagenes($tipo, $item['maxImagenes'] ?? null, $index);

            $idRaw = $item['id'] ?? null;
            $id = is_string($idRaw) && '' !== trim($idRaw)
                ? new TramiteDocumentoRequeridoId($idRaw)
                : TramiteDocumentoRequeridoId::generate();

            $documentos[] = new TramiteDocumentoRequerido(
                $id,
                $tramiteId,
                $fase,
                $nombre,
                trim((string) ($item['descripcion'] ?? '')),
                $this->resolveActivoPorDefecto($item),
                $tipo,
                $maxImagenes,
                self::FORMATO_ENTREGA,
                isset($item['orden']) ? (int) $item['orden'] : $index,
            );
        }

        return $documentos;
    }

    private function resolveMaxImagenes(TipoDocumentoRequerido $tipo, mixed $raw, int $index): int
    {
        if (TipoDocumentoRequerido::Individual === $tipo) {
            return 1;
        }

        if (!is_numeric($raw)) {
            throw new \InvalidArgumentException(
                sprintf('Indique cuántos archivos puede anexar el cliente en el documento %d.', $index),
            );
        }

        $maxImagenes = (int) $raw;
        if ($maxImagenes < self::MIN_IMAGENES_CONJUNTO || $maxImagenes > self::MAX_IMAGENES_CONJUNTO) {
            throw new \InvalidArgumentException(
                sprintf(
                    'El conjunto del documento %d debe permitir entre %d y %d archivos.',
                    $index,
                    self::MIN_IMAGENES_CONJUNTO,
                    self::MAX_IMAGENES_CONJUNTO,
                ),
            );
        }

        return $maxImagenes;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function resolveActivoPorDefecto(array $item): bool
    {
        if (array_key_exists('activoPorDefecto', $item)) {
            return (bool) $item['activoPorDefecto'];
        }

        if (array_key_exists('obligatorio', $item)) {
            return (bool) $item['obligatorio'];
        }

        return true;
    }
}
