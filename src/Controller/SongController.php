<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Output\Output;
use App\Core\Output\OutputProducer;
use App\Core\ToneSheet\ToneSheetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/songs/{id}', requirements: ['id' => '[a-z0-9-]+'], methods: ['GET'])]
final class SongController extends AbstractController
{
    public function __construct(
        private readonly ToneSheetRepository $toneSheets,
        private readonly OutputProducer $outputProducer,
    ) {
    }

    #[Route('', name: 'app_song')]
    public function show(string $id): Response
    {
        return $this->render('song/show.html.twig', ['output' => $this->output($id)]);
    }

    #[Route('/script.lua', name: 'app_song_script')]
    public function script(string $id): Response
    {
        return new Response($this->output($id)->script, headers: [
            'Content-Type' => 'text/x-lua; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, sprintf('rumblecast-%s.lua', $id)),
        ]);
    }

    private function output(string $id): Output
    {
        $toneSheet = $this->toneSheets->find($id) ?? throw new NotFoundHttpException(sprintf('No tone sheet for song "%s".', $id));

        return $this->outputProducer->produce($toneSheet);
    }
}
