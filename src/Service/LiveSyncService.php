<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Synchronisation en direct des clients sur le participant en cours.
 *
 * Le participant courant est écrit dans un fichier statique public (public/live/{mode}.json)
 * que les téléphones relisent chaque seconde. Apache le sert directement (304 si inchangé),
 * sans démarrer PHP : aucun processus php-fpm n'est monopolisé, contrairement au SSE.
 */
class LiveSyncService
{
    private string $liveFilePath;

    public function __construct(
        private readonly ParameterBagInterface $parameterBag,
        private readonly Filesystem $filesystem
    ) {
        // Un fichier par mode : les deux modes partagent le même dossier public (sous-domaines)
        $this->liveFilePath = $this->parameterBag->get('kernel.project_dir') . '/public/live/' . $this->parameterBag->get('app.mode') . '.json';
    }

    /**
     * Définit le participant courant à suivre.
     */
    public function setCurrentContestant(string $contestantId): void
    {
        $this->write($contestantId);
    }

    /**
     * Récupère l'ID du participant courant.
     */
    public function getCurrentContestant(): ?string
    {
        if (!$this->filesystem->exists($this->liveFilePath)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($this->liveFilePath), true);

        return is_array($data) && is_string($data['id'] ?? null) ? $data['id'] : null;
    }

    /**
     * Efface le participant courant.
     */
    public function clearCurrentContestant(): void
    {
        $this->write(null);
    }

    /**
     * Écriture atomique (fichier temporaire + rename) : un client ne lit jamais un fichier à moitié écrit.
     */
    private function write(?string $contestantId): void
    {
        $this->filesystem->dumpFile($this->liveFilePath, (string) json_encode(['id' => $contestantId]));
    }
}
