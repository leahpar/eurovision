<?php

namespace App\Controller;

use App\Service\ConfigService;
use App\Service\VoteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    public function __construct(
        private readonly ConfigService $configService,
        private readonly VoteService $voteService
    ) {
    }

    #[Route('/admin', name: 'app_admin')]
    public function index(): Response
    {
        // Récupérer les votes pour afficher la liste des joueurs
        // Forcer le rafraîchissement pour s'assurer d'avoir la dernière version
        $this->voteService->refreshVotes();
        $votes = $this->voteService->getAllVotes();
        $edition = $this->configService->getEdition();
        $teams = $this->configService->getTeams();
        
        return $this->render('admin/index.html.twig', [
            'edition' => $edition,
            'votes' => $votes,
            'teams' => $teams,
        ]);
    }

    #[Route('/admin/api/reset-votes', name: 'api_admin_reset_votes', methods: ['POST'])]
    public function resetVotes(): JsonResponse
    {
        try {
            $result = $this->voteService->resetVotes();

            if ($result) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Tous les votes ont été réinitialisés avec succès.'
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erreur lors de la réinitialisation des votes.'
                ], 500);
            }
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/admin/api/update-player/{userId}', name: 'api_admin_update_player', methods: ['POST'])]
    public function updatePlayer(Request $request, string $userId): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            $newPseudo = $data['newPseudo'] ?? '';
            $team = $data['team'] ?? '';

            if (empty($newPseudo) || empty($team)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Le pseudo et l\'équipe sont obligatoires'
                ], 400);
            }

            $validTeams = $this->configService->getTeams();
            if (!in_array($team, $validTeams, true)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => sprintf('L\'équipe "%s" n\'est pas valide.', $team)
                ], 400);
            }

            $result = $this->voteService->updateUser($userId, $newPseudo, $team);

            if ($result) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Les informations du joueur ont été mises à jour avec succès.'
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erreur lors de la mise à jour du joueur.'
                ], 500);
            }
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/admin/api/delete-player/{userId}', name: 'api_admin_delete_player', methods: ['DELETE'])]
    public function deletePlayer(string $userId): JsonResponse
    {
        try {
            $result = $this->voteService->deleteUser($userId);

            if ($result) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Le joueur a été supprimé avec succès.'
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression du joueur.'
                ], 500);
            }
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }
}