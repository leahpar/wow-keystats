<?php

namespace App\Service;

class RateLimiterService
{
    /** @var array<string, array<string, mixed>> */
    private array $buckets = [];
    
    public function __construct(
        private readonly int $maxRequests = 50,
        private readonly float $refillRate = 50.0 // requests per second
    ) {
    }

    /**
     * Vérifie si on peut faire une requête et attend si nécessaire
     */
    public function throttle(string $key = 'default'): void
    {
        $bucket = $this->getBucket($key);
        
        // Si pas assez de tokens, attendre
        if ($bucket['tokens'] < 1) {
            $waitTime = (1 - $bucket['tokens']) / $this->refillRate;
            usleep((int)($waitTime * 1000000)); // microseconds
            $bucket = $this->getBucket($key); // Recalculer après l'attente
        }
        
        // Consommer un token
        $bucket['tokens'] = max(0, $bucket['tokens'] - 1);
        $this->buckets[$key] = $bucket;
    }

    /**
     * Vérifie si on peut faire une requête sans attendre
     */
    public function canMakeRequest(string $key = 'default'): bool
    {
        $bucket = $this->getBucket($key);
        return $bucket['tokens'] >= 1;
    }

    /**
     * Récupère le bucket et recalcule les tokens disponibles
     * @return array<string, mixed>
     */
    private function getBucket(string $key): array
    {
        if (!isset($this->buckets[$key])) {
            $this->buckets[$key] = [
                'tokens' => $this->maxRequests,
                'last_refill' => microtime(true)
            ];
        }
        
        $bucket = $this->buckets[$key];
        
        // Recalculer les tokens basés sur le temps écoulé
        $now = microtime(true);
        $timePassed = $now - $bucket['last_refill'];
        $tokensToAdd = $timePassed * $this->refillRate;
        
        $bucket['tokens'] = min($this->maxRequests, $bucket['tokens'] + $tokensToAdd);
        $bucket['last_refill'] = $now;
        
        $this->buckets[$key] = $bucket;
        
        return $bucket;
    }

    /**
     * Retourne le nombre de tokens disponibles
     */
    public function getAvailableTokens(string $key = 'default'): float
    {
        return $this->getBucket($key)['tokens'];
    }

    /**
     * Reset le bucket (utile pour les tests)
     */
    public function reset(string $key = 'default'): void
    {
        unset($this->buckets[$key]);
    }
}