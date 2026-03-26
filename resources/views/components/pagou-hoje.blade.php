@php
    $pagadoresFake = [
        ["id" => 5902, "nome" => "Fortune Rabbit", "imagem" => "https://imagensfivers.com/Games/Topgames/1.webp", "valor" => "3.892.971,00", "codigo" => "1543462"],
        ["id" => 5901, "nome" => "Aviator", "imagem" => "https://imagensfivers.com/Games/Topgames/2.webp", "valor" => "2.543.120,50", "codigo" => "aviator"],
        ["id" => 5903, "nome" => "Roleta Brasileira", "imagem" => "https://imagensfivers.com/Games/Topgames/3.webp", "valor" => "1.890.550,00", "codigo" => "roleta-brasileira"],
        ["id" => 5904, "nome" => "Fortune Tiger", "imagem" => "https://imagensfivers.com/Games/Topgames/4.webp", "valor" => "1.654.320,00", "codigo" => "126"],
        ["id" => 5905, "nome" => "Fortune Dragão", "imagem" => "https://imagensfivers.com/Games/Topgames/5.webp", "valor" => "1.432.890,75", "codigo" => "1695365"],
        ["id" => 126, "nome" => "Mines", "imagem" => "https://imagensfivers.com/Games/Spribe/mines.webp", "valor" => "1.234.567,00", "codigo" => "mines"],
        ["id" => 123, "nome" => "Aviator Spribe", "imagem" => "https://imagensfivers.com/Games/Spribe/Aviator.webp", "valor" => "987.654,00", "codigo" => "aviator"],
        ["id" => 6, "nome" => "Fortune Tiger PG", "imagem" => "https://imagensfivers.com/Games/Pgsoft/126.webp", "valor" => "876.543,25", "codigo" => "126"],
        ["id" => 7, "nome" => "Fortune OX", "imagem" => "https://imagensfivers.com/Games/Pgsoft/98.webp", "valor" => "765.432,00", "codigo" => "98"],
        ["id" => 8, "nome" => "Fortune Mouse", "imagem" => "https://imagensfivers.com/Games/Pgsoft/68.webp", "valor" => "654.321,50", "codigo" => "68"],
        ["id" => 5906, "nome" => "Fortune OX TOP", "imagem" => "https://imagensfivers.com/Games/Topgames/6.webp", "valor" => "543.210,00", "codigo" => "98"],
        ["id" => 1, "nome" => "Big Bass Splash", "imagem" => "https://imagensfivers.com/Games/Pragmatic/vs10txbigbass.webp", "valor" => "432.109,75", "codigo" => "vs10txbigbass"],
        ["id" => 2, "nome" => "Sugar Rush", "imagem" => "https://imagensfivers.com/Games/Pragmatic/vs20sugarrush.webp", "valor" => "321.098,00", "codigo" => "vs20sugarrush"],
        ["id" => 3, "nome" => "Aztec Gems", "imagem" => "https://imagensfivers.com/Games/Pragmatic/vs9aztecgemsdx.webp", "valor" => "210.987,50", "codigo" => "vs9aztecgemsdx"],
        ["id" => 4, "nome" => "Joker Jewels", "imagem" => "https://imagensfivers.com/Games/Pragmatic/vs5joker.webp", "valor" => "198.765,00", "codigo" => "vs5joker"]
    ];
@endphp

<div class="pagou-hoje-section mb-5 mt-5">
    <h3 style="font-size: 1.5rem; font-weight: 700; color: #22c55e; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
        🤑 Pagou Hoje
    </h3>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 1rem;">
        @foreach($pagadoresFake as $index => $jogo)
            <div class="fortune-card" style="
                background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
                border: 2px solid #22c55e;
                border-radius: 12px;
                padding: 0.75rem;
                text-align: center;
                position: relative;
                overflow: hidden;
                transition: transform 0.3s ease, box-shadow 0.3s ease;
                cursor: pointer;
            " onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 25px rgba(34, 197, 94, 0.3)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                
                <div style="
                    position: absolute;
                    top: 0.5rem;
                    left: 0.5rem;
                    background: #22c55e;
                    color: #000;
                    width: 24px;
                    height: 24px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-weight: 700;
                    font-size: 0.75rem;
                    z-index: 10;
                ">
                    {{ $index + 1 }}
                </div>
                
                <div style="
                    position: absolute;
                    top: 0.5rem;
                    right: 0.5rem;
                    width: 20px;
                    height: 20px;
                ">
                    <svg viewBox="0 0 512 512" fill="#22c55e">
                        <path d="M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM369 209L241 337c-9.4 9.4-24.6 9.4-33.9 0l-64-64c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0l47 47L335 175c9.4-9.4 24.6-9.4 33.9 0s9.4 24.6 0 33.9z"/>
                    </svg>
                </div>
                
                <a href="/game/{{ $jogo['codigo'] }}" style="text-decoration: none; color: inherit;">
                    <img src="{{ $jogo['imagem'] }}" alt="{{ $jogo['nome'] }}" style="
                        width: 100%;
                        aspect-ratio: 1;
                        object-fit: cover;
                        border-radius: 8px;
                        margin-bottom: 0.5rem;
                    ">
                    
                    <div class="game-title" style="
                        font-size: 0.875rem;
                        font-weight: 600;
                        color: #fff;
                        margin-bottom: 0.25rem;
                        white-space: nowrap;
                        overflow: hidden;
                        text-overflow: ellipsis;
                    ">
                        {{ $jogo['nome'] }}
                    </div>
                    
                    <div class="paid-amount-text" style="
                        font-size: 1rem;
                        font-weight: 700;
                        color: #22c55e;
                        margin-bottom: 0.5rem;
                    ">
                        R$ {{ $jogo['valor'] }}
                    </div>
                    
                    <button style="
                        width: 100%;
                        padding: 0.5rem;
                        background: #22c55e;
                        color: #000;
                        border: none;
                        border-radius: 6px;
                        font-weight: 600;
                        font-size: 0.875rem;
                        cursor: pointer;
                        transition: background 0.3s ease;
                    " onmouseover="this.style.background='#16a34a';" onmouseout="this.style.background='#22c55e';">
                        Jogar
                    </button>
                </a>
            </div>
        @endforeach
    </div>
</div>

<style>
.pagou-hoje-section {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 1rem;
}

.fortune-card:hover {
    animation: pulse-border 2s infinite;
}

@keyframes pulse-border {
    0%, 100% { border-color: #22c55e; }
    50% { border-color: #16a34a; }
}

@media (max-width: 640px) {
    .pagou-hoje-section > div[style*="grid"] {
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)) !important;
        gap: 0.75rem !important;
    }
    
    .fortune-card {
        padding: 0.5rem !important;
    }
    
    .game-title {
        font-size: 0.75rem !important;
    }
    
    .paid-amount-text {
        font-size: 0.875rem !important;
    }
}
</style>
