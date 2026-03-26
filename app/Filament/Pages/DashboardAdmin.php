<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\DepositsVsWithdrawals7Days;
use App\Filament\Widgets\DepositsByHourToday;
use App\Filament\Widgets\NewUsers14Days;
use App\Filament\Widgets\TopDepositorsThisMonth;

use App\Livewire\WalletOverview;
use Illuminate\Support\HtmlString;
use App\Filament\Widgets\HouseProfitOverview;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Pages\Dashboard\Actions\FilterAction;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;

class DashboardAdmin extends \Filament\Pages\Dashboard
{
    use HasFiltersForm, HasFiltersAction;

    /**
     * Subtítulo do painel
     */
    public function getSubheading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        return "Bem-vindo(a) de volta, Admin! Seu painel está pronto para você.";
    }

    /**
     * Filtros do painel (fica no drawer de filtros do Filament)
     */
    public function filtersForm(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('SISTEMAS IGAMING CRIOU ESSA PLATAFORMA PARA VOCÊ')
                    ->description(new HtmlString('
                        <div style="font-weight: 600; display: flex; align-items: center; flex-wrap: wrap; gap: 10px;">
                            SIGA NOSSO PERFIL OFICIAL. ACESSE AGORA!
                            <a class="dark:text-white"
                               style="font-size: 14px; font-weight: 600; min-width: 127px; display: inline-flex; background-color: #00b91e; padding: 10px; border-radius: 11px; justify-content: center;"
                               href="https://www.instagram.com/sistemasigaming?igsh=ZzNkd3J3NmkxYnRo&utm_source=qr" target="_blank">Instagram</a>
                            <a class="dark:text-white"
                               style="font-size: 14px; font-weight: 600; min-width: 127px; display: inline-flex; background-color: #00b91e; padding: 10px; border-radius: 11px; justify-content: center;"
                               href="https:" target="_blank">Whatsapp</a>
                        </div>
                    ')),

                Section::make('Filtros do painel')
                    ->schema([
                        DatePicker::make('startDate')->label('Data Inicial'),
                        DatePicker::make('endDate')->label('Data Final'),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * Ação de Filtro no header (abre o drawer com o mesmo form acima)
     */
    protected function getHeaderActions(): array
    {
        return [
            FilterAction::make()
                ->label('Filtro')
                ->form([
                    DatePicker::make('startDate')->label('Data Inicial'),
                    DatePicker::make('endDate')->label('Data Final'),
                ]),
        ];
    }

    /**
     * Widgets exibidos nesta dashboard
     */
    public function getWidgets(): array
    {
        return [
            // Seu componente Livewire existente
            WalletOverview::class,
            HouseProfitOverview::class,

            // KPIs e gráficos
            StatsOverview::class,
            DepositsVsWithdrawals7Days::class,
            DepositsByHourToday::class,
            NewUsers14Days::class,
            TopDepositorsThisMonth::class,
        ];
    }
}
