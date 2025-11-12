<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Project\VO\Amount;
use Battuta\Api\Domain\Project\VO\Description;
use Battuta\Api\Domain\Project\VO\Id;
use Battuta\Api\Domain\Project\VO\Status;

final class ProjectLogistics
{
    /** Identidade técnica (auto-incremento). */
    private ?int $id;
    /** FK para o Projeto ou Kit. */
    private Id $idParent;
    /** Descrição da logística. */
    private Description $description;

    /** @var ProjectFreight[] $freights Fretes. */
    private array $freights;
    /** Valor de venda do frete. */
    private Amount $sellingFreight;
    /** Percentual de markup. */
    private Amount $markupPercent;
    /** Resultado unitário. */
    private Amount $resultUnitary;
    /** Resultado total. */
    private Amount $resultTotal;
    /** Resultado CM. */
    private Amount $resultCm;
    /** Status da logística. */
    private Status $status;
    /** Data de registro. */
    private string $registeredAt;
    /** Data de atualização. */
    private string $updatedAt;

    /** @param ProjectFreight[]|null $freights */
    private function __construct(
        ?int        $id,
        Id          $idParent,
        Description $description,
        array       $freights,
        Amount      $sellingFreight,
        Amount      $markupPercent,
        Amount      $resultUnitary,
        Amount      $resultTotal,
        Amount      $resultCm,
        Status      $status,
        string      $registeredAt,
        string      $updatedAt
    )
    {
        $this->id = $id;
        $this->idParent = $idParent;
        $this->description = $description;
        $this->freights = $freights;
        $this->sellingFreight = $sellingFreight;
        $this->markupPercent = $markupPercent;
        $this->resultUnitary = $resultUnitary;
        $this->resultTotal = $resultTotal;
        $this->resultCm = $resultCm;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Cria uma nova instância de logística de projeto.
     * Garante as invariantes antes de construir o agregado.
     *
     * @param Id $idParent
     * @param Description $description
     * @param array $freights
     * @param Amount $sellingFreight
     * @param Amount $markupPercent
     * @return self
     */
    public static function register(
        ?int         $id,
        Id          $idParent,
        Description $description,
        array       $freights,
        Amount      $sellingFreight,
        Amount      $markupPercent
    ): self
    {
        $now = date('Y-m-d H:i:s');
        $status = Status::fromString('PENDING');

        $instance = new self(
            $id ?? null,
            $idParent,
            $description,
            $freights,
            $sellingFreight,
            $markupPercent,
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            $status,
            $now,
            $now
        );

        $instance->calculate();
        return $instance;
    }

    /**
     * Reidrata uma entidade persistida.
     * Usado pelo repositório para reconstruir o agregado a partir do armazenamento.
     *
     * @param int|null $id
     * @param Id $idParent
     * @param Description $description
     * @param array $freights
     * @param Amount $sellingFreight
     * @param Amount $markupPercent
     * @param Amount $resultUnitary
     * @param Amount $resultTotal
     * @param Amount $resultCm
     * @param Status $status
     * @param string $registeredAt
     * @param string $updatedAt
     * @return self
     */
    public static function rehydrate(
        ?int        $id,
        Id          $idParent,
        Description $description,
        array       $freights,
        Amount      $sellingFreight,
        Amount      $markupPercent,
        Amount      $resultUnitary,
        Amount      $resultTotal,
        Amount      $resultCm,
        Status      $status,
        string      $registeredAt,
        string      $updatedAt
    ): self
    {
        return new self(
            $id,
            $idParent,
            $description,
            $freights,
            $sellingFreight,
            $markupPercent,
            $resultUnitary,
            $resultTotal,
            $resultCm,
            $status,
            $registeredAt,
            $updatedAt
        );
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function idParent(): Id
    {
        return $this->idParent;
    }

    /**
     * Retorna o ID do kit se esta logística estiver associada a um kit.
     * Retorna null se estiver associada diretamente ao projeto.
     *
     * @return int|null
     */
    public function idKit(): ?int
    {
        return $this->idParent->value();
    }

    public function description(): Description
    {
        return $this->description;
    }

    public function freights(): array
    {
        return $this->freights;
    }

    public function totalFreight()
    {
        return !empty($this->freights) ? Amount::fromOptional(array_sum(array_map(fn(ProjectFreight $freight) => $freight->costFreight()->value(), $this->freights()))) : Amount::fromOptional(null);
    }

    public function sellingFreight(): Amount
    {
        return $this->sellingFreight;
    }

    public function markupPercent(): Amount
    {
        return $this->markupPercent;
    }

    public function resultUnitary(): Amount
    {
        return $this->resultUnitary;
    }

    public function resultTotal(): Amount
    {
        return $this->resultTotal;
    }

    public function resultCm(): Amount
    {
        return $this->resultCm;
    }

    public function status(): Status
    {
        return $this->status;
    }

    public function registeredAt(): string
    {
        return $this->registeredAt;
    }

    public function updatedAt(): string
    {
        return $this->updatedAt;
    }

    /**
     * Atualiza a descrição logística.
     *
     * @param Description $description
     * @return void
     */
    public function changeDescription(Description $description): void
    {
        $this->description = $description;
        $this->touch();
    }

    /**
     * Atualiza o custo do frete e recalcula automaticamente o resultado unitário.
     *
     * @param ProjectFreight $freight
     * @return void
     */
    public function addFreight(array $freight): void
    {
        $this->freights[] = $freight;
        $this->calculate();
        $this->touch();
    }

    /**
     * Calcular a conta do Revenda.
     * @return void
     */
    public function calculate(): void
    {
        $this->calculateMargin();
        $this->touch();
    }

    /**
     * Recalcula automaticamente a margem de contribuição (result_cm).
     * Fórmula: (Resultado Unitário / Valor de Venda do Frete) × 100
     */
    private function calculateMargin(): void
    {
        if ($this->sellingFreight->value() > 0) {
            $this->resultCm = Amount::fromSelling(($this->resultUnitary->value() / $this->sellingFreight->value()) * 100);
        } else {
            $this->resultCm = Amount::fromSelling(0);
        }
        $this->touch();
    }

    /** Atualiza o status da operação logística. */
    public function changeStatus(Status $status): void
    {
        $this->status = $status;
        $this->touch();
    }

    /** Atualiza a marca temporal de modificação. */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /** Converte o objeto para array. */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idParent' => $this->idParent->value(),
            'description' => $this->description->value(),
            'freights' => !empty($this->freights) ? array_map(fn(ProjectFreight $freight) => $freight->toArray(), $this->freights) : [],
            'sellingFreight' => $this->sellingFreight->value(),
            'markupPercent' => $this->markupPercent->value(),
            'resultUnitary' => $this->resultUnitary->value(),
            'resultTotal' => $this->resultTotal->value(),
            'resultCm' => $this->resultCm->value(),
            'status' => $this->status->value(),
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
