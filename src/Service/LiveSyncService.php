<?php

namespace App\Service;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Service pour gérer la synchronisation en direct des clients sur un participant spécifique.
 */
class LiveSyncService
{
    private const CACHE_KEY = 'current_contestant_id';
    private const CACHE_TTL = 3600; // 1 heure

    public function __construct(
        private readonly CacheInterface $cache
    ) {
    }

    /**
     * Définit le participant courant à suivre.
     */
    public function setCurrentContestant(string $contestantId): void
    {
        $this->cache->delete(self::CACHE_KEY);
        $this->cache->get(self::CACHE_KEY, function (ItemInterface $item) use ($contestantId) {
            $item->expiresAfter(self::CACHE_TTL);
            return $contestantId;
        });
    }

    /**
     * Récupère l'ID du participant courant.
     */
    public function getCurrentContestant(): ?string
    {
        try {
            return $this->cache->get(self::CACHE_KEY, function (ItemInterface $item) {
                $item->expiresAfter(self::CACHE_TTL);
                return null;
            });
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Efface le participant courant.
     */
    public function clearCurrentContestant(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }
}
