@props([
    'type' => 'due',
    'value' => "''",
])
{{-- Etiquetas de situação — porte de components/cd/StatusPill.tsx.
     $value é sempre uma expressão Alpine. `type` escolhe o mapa:
       due      → situação da cota      (aberta | paga | vencida | acordo) — $value DEVE vir de $q.dueStatus(due), nunca due.status direto
       booking  → situação da reserva   (solicitada | aprovada | recusada | cancelada)
       ticket   → situação da ocorrência (aberta | em-andamento | resolvida | cancelada)
       priority → prioridade da ocorrência (baixa | media | alta) --}}
@switch($type)
    @case('due')
        <x-ui.badge :color="'({ aberta: \'warning\', paga: \'success\', vencida: \'error\', acordo: \'brand\' })[' . $value . ']'" dot>
            <span x-text="$t('dueStatus.' + ({{ $value }}))"></span>
        </x-ui.badge>
        @break

    @case('booking')
        <x-ui.badge :color="'({ solicitada: \'warning\', aprovada: \'success\', recusada: \'error\', cancelada: \'gray\' })[' . $value . ']'" dot>
            <span x-text="$t('bookingStatus.' + ({{ $value }}))"></span>
        </x-ui.badge>
        @break

    @case('ticket')
        <x-ui.badge :color="'({ aberta: \'warning\', \'em-andamento\': \'brand\', resolvida: \'success\', cancelada: \'gray\' })[' . $value . ']'" dot>
            <span x-text="$t('ticketStatus.' + ({{ $value }}))"></span>
        </x-ui.badge>
        @break

    @case('priority')
        <x-ui.badge :color="'({ alta: \'error\', media: \'warning\', baixa: \'gray\' })[' . $value . ']'"
            :iconExpr="'({ alta: \'alert-triangle\', media: \'alert-circle\', baixa: \'info\' })[' . $value . ']'"
            :iconNames="['alert-triangle', 'alert-circle', 'info']">
            <span x-text="$t('priority.' + ({{ $value }}))"></span>
        </x-ui.badge>
        @break
@endswitch
