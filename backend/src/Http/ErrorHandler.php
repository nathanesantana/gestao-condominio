<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\CpfConflictException;
use App\Exception\HttpException;
use App\Exception\IntegrityConflictException;
use App\Exception\MethodNotAllowedException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use Throwable;

/**
 * Traduz exceções em respostas HTTP.
 * É o único lugar que conhece o formato JSON de erro: as exceções de domínio
 * (NotFoundException, ValidationException, CpfConflictException,
 * IntegrityConflictException) carregam apenas dados semânticos e não conhecem
 * status HTTP nem detalhes de banco de dados (PDO).
 */
final class ErrorHandler
{
    public function toResponse(Throwable $exception): Response
    {
        if ($exception instanceof ValidationException) {
            return $this->validationResponse($exception);
        }

        if ($exception instanceof NotFoundException) {
            return $this->notFoundResponse($exception);
        }

        if ($exception instanceof CpfConflictException) {
            return $this->cpfConflictResponse($exception);
        }

        if ($exception instanceof IntegrityConflictException) {
            return $this->integrityResponse($exception);
        }

        if (!$exception instanceof HttpException) {
            error_log(sprintf('[api] %s: %s', $exception::class, $exception->getMessage()));

            return Response::json([
                'error' => [
                    'code' => 'internal_error',
                    'message' => 'Erro interno do servidor.',
                ],
            ], 500);
        }

        return Response::json(
            ['error' => $this->payload($exception)],
            $exception->status(),
            $this->headersFor($exception),
        );
    }

    private function validationResponse(ValidationException $exception): Response
    {
        return Response::json([
            'error' => [
                'code' => 'validation_error',
                'message' => $exception->getMessage(),
                'fields' => $exception->fields(),
            ],
        ], 422);
    }

    private function notFoundResponse(NotFoundException $exception): Response
    {
        return Response::json([
            'error' => [
                'code' => 'not_found',
                'message' => $exception->getMessage(),
            ],
        ], 404);
    }

    private function cpfConflictResponse(CpfConflictException $exception): Response
    {
        return Response::json([
            'error' => [
                'code' => 'cpf_conflict',
                'message' => $exception->getMessage(),
                'fields' => ['cpf' => $exception->getMessage()],
            ],
        ], 409);
    }

    private function integrityResponse(IntegrityConflictException $exception): Response
    {
        $detalhe = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
        error_log(sprintf('[api] integridade: %s', $detalhe));

        return Response::json([
            'error' => [
                'code' => 'integrity_conflict',
                'message' => $exception->getMessage(),
            ],
        ], 409);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(HttpException $exception): array
    {
        return [
            'code' => $exception->errorCode(),
            'message' => $exception->getMessage(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function headersFor(HttpException $exception): array
    {
        if ($exception instanceof MethodNotAllowedException) {
            return ['Allow' => implode(', ', $exception->allowedMethods())];
        }

        return [];
    }
}
