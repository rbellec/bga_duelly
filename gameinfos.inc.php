<?php

declare(strict_types=1);

$gameinfos = [
    'game_name' => 'Duelly',
    'publisher' => '',
    'publisher_website' => '',
    'publisher_bgg_id' => 0,
    'bgg_id' => 0,

    'players' => [2],
    'suggest_player_number' => 2,
    'not_recommend_player_number' => null,

    'estimated_duration' => 20,
    'fast_additional_time' => 30,
    'medium_additional_time' => 40,
    'slow_additional_time' => 50,

    'tie_breaker_description' => '',
    // 2-player game: keep score-based ranking (winner=1, loser=0). BGA's
    // doc warns against losers_not_ranked=true in 2p games — it triggered
    // the LB_GAME_RESULT placeholder in the post-game stats panel.
    'losers_not_ranked' => false,
    'solo_mode_ranked' => false,
    'is_coop' => 0,
    'language_dependency' => false,

    'player_colors' => ['dc3545', '2b7de9'],

    'favorite_colors_support' => false,
    'disable_player_order_swap_on_rematch' => false,

    'game_interface_width' => [
        'min' => 740,
    ],

    // Ratings (complexity/luck/strategy/diplomacy) and beta flag are now set
    // via the Game Metadata Manager in BGA Studio — see doc/BGA_METADATA.md
    'exception_on_warning' => true,
];
