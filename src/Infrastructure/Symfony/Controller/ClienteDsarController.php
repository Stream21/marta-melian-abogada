<?php

declare(strict_types=1);

namespace App\Infrastructure\Symfony\Controller;

use App\Application\UseCase\AnonimizarClienteUseCase;
use App\Application\UseCase\ExportarDatosClienteDsarUseCase;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/api/clientes/{id}/dsar', name: 'api_clientes_dsar_')]
#[IsGranted('ROLE_ADMIN')]
final class ClienteDsarController extends AbstractController
{
    public function __construct(
        private ExportarDatosClienteDsarUseCase $exportar,
        private AnonimizarClienteUseCase $anonimizar,
    ) {
    }

    #[Route(path: '/export', name: 'export', methods: ['GET'])]
    public function export(string $id): JsonResponse
    {
        try {
            return new JsonResponse(($this->exportar)($id));
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route(path: '/anonimizar', name: 'anonimizar', methods: ['POST'])]
    public function anonimizar(string $id): JsonResponse
    {
        try {
            ($this->anonimizar)($id);

            return new JsonResponse(['success' => true]);
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}
