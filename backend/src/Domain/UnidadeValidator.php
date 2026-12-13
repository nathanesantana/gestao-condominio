<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Validação de campos da unidade habitacional independente de HTTP e banco.
 */
final class UnidadeValidator implements UnidadeValidatorInterface
{
    private const BLOCO_MAXIMO = 20;
    private const APARTAMENTO_MAXIMO = 10;
    private const ANDAR_MAXIMO = 200;

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {
        $normalizados = [
            'bloco' => $this->normalizarEspacos($this->texto($dados, 'bloco')),
            'numero_apartamento' => $this->normalizarEspacos($this->texto($dados, 'numero_apartamento')),
            'andar' => $this->texto($dados, 'andar'),
            'id_morador' => $this->texto($dados, 'id_morador'),
        ];

        $erros = array_filter(
            [
                'bloco' => $this->validarBloco($normalizados['bloco']),
                'numero_apartamento' => $this->validarApartamento($normalizados['numero_apartamento']),
                'andar' => $this->validarAndar($normalizados['andar']),
                'id_morador' => $this->validarMorador($normalizados['id_morador']),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($normalizados, $erros);
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function texto(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        if (is_bool($valor) || !is_scalar($valor)) {
            return '';
        }

        return trim((string) $valor);
    }

    private function normalizarEspacos(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', $valor) ?? $valor;
    }

    private function validarBloco(string $bloco): ?string
    {
        if ($bloco === '') {
            return 'O bloco é obrigatório.';
        }

        if (mb_strlen($bloco) > self::BLOCO_MAXIMO) {
            return sprintf('O bloco deve ter no máximo %d caracteres.', self::BLOCO_MAXIMO);
        }

        if (preg_match('/^[\p{L}\p{N} .\-]+$/u', $bloco) !== 1) {
            return 'O bloco contém caracteres inválidos.';
        }

        return null;
    }

    private function validarApartamento(string $apartamento): ?string
    {
        if ($apartamento === '') {
            return 'O número do apartamento é obrigatório.';
        }

        if (mb_strlen($apartamento) > self::APARTAMENTO_MAXIMO) {
            return sprintf('O número do apartamento deve ter no máximo %d caracteres.', self::APARTAMENTO_MAXIMO);
        }

        if (preg_match('#^[A-Za-z0-9\-/]+$#', $apartamento) !== 1) {
            return 'O número do apartamento contém caracteres inválidos.';
        }

        return null;
    }

    private function validarAndar(string $andar): ?string
    {
        if ($andar === '') {
            return 'O andar é obrigatório.';
        }

        if (preg_match('/^\d+$/', $andar) !== 1) {
            return 'O andar deve ser um número inteiro não negativo.';
        }

        if ((int) $andar > self::ANDAR_MAXIMO) {
            return sprintf('O andar deve ser no máximo %d.', self::ANDAR_MAXIMO);
        }

        return null;
    }

    private function validarMorador(string $idMorador): ?string
    {
        if ($idMorador === '') {
            return 'Selecione um morador responsável.';
        }

        if (preg_match('/^\d+$/', $idMorador) !== 1 || (int) $idMorador <= 0) {
            return 'O morador responsável informado é inválido.';
        }

        return null;
    }
}
