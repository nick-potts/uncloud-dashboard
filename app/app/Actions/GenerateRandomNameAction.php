<?php

namespace App\Actions;

class GenerateRandomNameAction
{
    private array $adjectives = [
        'autumn', 'hidden', 'bitter', 'misty', 'silent', 'empty', 'dry', 'dark',
        'summer', 'icy', 'delicate', 'quiet', 'white', 'cool', 'spring', 'winter',
        'patient', 'twilight', 'dawn', 'crimson', 'wispy', 'weathered', 'blue',
        'billowing', 'broken', 'cold', 'falling', 'frosty', 'green', 'long',
        'late', 'lingering', 'bold', 'little', 'morning', 'muddy', 'old', 'red',
        'rough', 'still', 'small', 'sparkling', 'throbbing', 'shy', 'wandering',
        'withered', 'wild', 'black', 'young', 'holy', 'solitary', 'fragrant',
        'aged', 'snowy', 'proud', 'floral', 'restless', 'divine', 'polished',
        'ancient', 'purple', 'lively', 'nameless', 'lucky', 'odd', 'tiny',
        'free', 'dry', 'yellow', 'orange', 'gentle', 'elastic', 'super',
        'pink', 'royal', 'broad', 'steep', 'flat', 'square', 'round', 'mute',
        'noisy', 'hushed', 'raspy', 'soft', 'shrill', 'rapid', 'sweet', 'curly',
        'calm', 'jolly', 'fancy', 'plain', 'shinny',
    ];

    private array $nouns = [
        'waterfall', 'river', 'breeze', 'moon', 'rain', 'wind', 'sea', 'morning',
        'snow', 'lake', 'sunset', 'pine', 'shadow', 'leaf', 'dawn', 'glitter',
        'forest', 'hill', 'cloud', 'meadow', 'sun', 'glade', 'bird', 'brook',
        'butterfly', 'bush', 'dew', 'dust', 'field', 'fire', 'flower', 'firefly',
        'feather', 'grass', 'haze', 'mountain', 'night', 'pond', 'darkness',
        'snowflake', 'silence', 'sound', 'sky', 'shape', 'surf', 'thunder',
        'violet', 'water', 'wildflower', 'wave', 'water', 'resonance', 'sun',
        'wood', 'dream', 'cherry', 'tree', 'fog', 'frost', 'voice', 'paper',
        'frog', 'smoke', 'star', 'ocean', 'canyon', 'volcano', 'galaxy', 'planet',
        'crystal', 'ember', 'valley', 'stone', 'prism', 'aurora', 'reef',
        'lagoon', 'comet', 'horizon', 'nebula', 'stream', 'meteor', 'peak',
    ];

    public function __invoke(): string
    {
        $adjective = $this->adjectives[array_rand($this->adjectives)];
        $noun = $this->nouns[array_rand($this->nouns)];

        return "{$adjective}-{$noun}";
    }
}
