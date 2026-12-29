<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Controller\Statement;

use Carbon\Carbon;
use DemosEurope\DemosplanAddon\Contracts\Events\UpdateTagEventInterface;
use DemosEurope\DemosplanAddon\Contracts\Exceptions\TagImportHeaderExceptionInterface;
use DemosEurope\DemosplanAddon\Contracts\PermissionsInterface;
use demosplan\DemosPlanCoreBundle\Attribute\DplanPermissions;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Event\Tag\UpdateTagEvent;
use demosplan\DemosPlanCoreBundle\Exception\DuplicatedTagTitleException;
use demosplan\DemosPlanCoreBundle\Exception\TagImportDescriptionTooLongException;
use demosplan\DemosPlanCoreBundle\Exception\TagImportValidationException;
use demosplan\DemosPlanCoreBundle\Exception\ViolationsException;
use demosplan\DemosPlanCoreBundle\Logic\FileService;
use demosplan\DemosPlanCoreBundle\Logic\FileUploadService;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\NameGenerator;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\ProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\Statement\StatementHandler;
use demosplan\DemosPlanCoreBundle\Logic\Statement\TagListCsvExporter;
use demosplan\DemosPlanCoreBundle\Repository\TagTopicRepository;
use demosplan\DemosPlanCoreBundle\Traits\CanTransformRequestVariablesTrait;
use Exception;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function array_key_exists;

class DemosPlanStatementTagController extends DemosPlanStatementController
{
    use CanTransformRequestVariablesTrait;

    /**
     * Up to this number of invalid rows they are listed in the message, otherwise a general message is shown.
     */
    private const MAX_LISTED_INVALID_IMPORT_ROWS = 3;

    /**
     * Up to this number of too long descriptions are listed in the message, the rest is only counted.
     */
    private const MAX_LISTED_TOO_LONG_DESCRIPTIONS = 3;

    /**
     * Renders the admin view of a single tag.
     *
     * @return RedirectResponse|Response
     *
     * @throws Exception
     */
    #[DplanPermissions('area_admin_statements_tag')]
    #[Route(path: '/verfahren/{procedure}/tag/{tag}', name: 'DemosPlan_statement_administration_tag', options: ['expose' => true], defaults: ['master' => false])]
    public function tagView(
        PermissionsInterface $permissions,
        ProcedureService $procedureService,
        Request $request,
        StatementHandler $statementHandler,
        TranslatorInterface $translator,
        string $procedure,
        string $tag,
        EventDispatcherInterface $eventDispatcher,
    ): Response {
        $requestPost = $request->request->all();
        $data = [];

        $data['action'] = null;
        if (array_key_exists('r_attachmode', $requestPost)) {
            $data['action'] = $requestPost['r_attachmode'];
        }
        $data['tagTitle'] = null;
        if (array_key_exists('r_tagTitle', $requestPost)) {
            $data['tagTitle'] = $requestPost['r_tagTitle'];
        }
        $data['boilerplateTitle'] = null;
        if (array_key_exists('r_boilerplateTitle', $requestPost)) {
            $data['boilerplateTitle'] = $requestPost['r_boilerplateTitle'];
        }
        $data['boilerplateText'] = null;
        if (array_key_exists('r_boilerplateText', $requestPost)) {
            $data['boilerplateText'] = $requestPost['r_boilerplateText'];
        }
        $data['boilerplateId'] = null;
        if (\array_key_exists('r_boilerplateId', $requestPost)) {
            $data['boilerplateId'] = $requestPost['r_boilerplateId'];
        }
        $data['defaultAssigneeId'] = null;
        if ($permissions->hasPermission('feature_tag_default_assignee')
            && array_key_exists('r_defaultAssigneeId', $requestPost)) {
            $data['defaultAssigneeId'] = $requestPost['r_defaultAssigneeId'];
        }
        $data['description'] = null;
        if ($permissions->hasPermission('field_tag_description')
            && array_key_exists('r_tagDescription', $requestPost)) {
            $data['description'] = $requestPost['r_tagDescription'];
        }
        $isSaved = true;
        try {
            $statementHandler->handleTagBoilerplate($tag, $data, $procedure);
        } catch (ViolationsException $violationsException) {
            $this->getMessageBag()->addViolationExceptions($violationsException);
            $isSaved = false;
        }
        $templateVars = [];
        $tagEntity = $statementHandler->getTag($tag);
        if (null === $tagEntity) {
            $message = $translator->trans('error.tag.notfound');
            $this->logger->warning($message, ['tagId' => $tag]);
            $this->getMessageBag()->add('error', $message);

            return $this->redirectToRoute('DemosPlan_statement_administration_tags', ['procedure' => $procedure]);
        }
        $templateVars['tag'] = $tagEntity;
        $templateVars['procedureTemplate'] = $tagEntity->getTopic()->getProcedure()->getMaster();
        $templateVars['boilerplates'] = $procedureService->getBoilerplateList($procedure);
        if ($permissions->hasPermission('feature_tag_default_assignee')) {
            $templateVars['authorizedUsers'] = $procedureService->getAuthorizedUsers($procedure)
                ->sortBy(static fn (User $user): string => $user->getFullname())
                ->values();
        }
        if ($isSaved && null !== $data['action']) {
            $this->getMessageBag()->add('confirm', 'confirm.tag.edited');
            $eventDispatcher->dispatch(
                new UpdateTagEvent($tagEntity->getId()),
                UpdateTagEventInterface::class
            );

            return $this->redirectToRoute('DemosPlan_statement_administration_tags', ['procedure' => $procedure]);
        }

        return $this->render(
            '@DemosPlanCore/DemosPlanStatement/edit_tag.html.twig',
            [
                'templateVars' => $templateVars,
                'title'        => 'tag.administration_single',
                'procedure'    => $procedure,
                'tag'          => $tag,
            ]
        );
    }

    /**
     * List of Tags that are being used in this procedures.
     *
     * @return RedirectResponse|Response
     *
     * @throws Exception
     */
    #[DplanPermissions('area_admin_statements_tag')]
    #[Route(path: '/verfahren/{procedure}/schlagworte', name: 'DemosPlan_statement_administration_tags', options: ['expose' => true], defaults: ['master' => false])]
    public function tagList(
        TranslatorInterface $translator,
        CurrentProcedureService $currentProcedureService,
        string $procedure,
    ): Response {
        $templateVars = [];

        $templateVars['procedure'] = $procedure;
        $title = $translator->trans('tag.administration');
        $templateVars['procedureTemplate'] = $currentProcedureService->getProcedure()?->getMaster() ?? false;

        return $this->render(
            '@DemosPlanCore/DemosPlanStatement/list_tags.html.twig',
            [
                'templateVars' => $templateVars,
                'title'        => $title,
                'procedure'    => $procedure,
            ]
        );
    }

    /**
     * Exports the list of Tags (and their Topics and boilerplates) of the given procedure as CSV.
     */
    #[DplanPermissions('area_admin_statements_tag')]
    #[Route(
        path: '/verfahren/{procedureId}/schlagworte/export/csv',
        name: 'DemosPlan_statement_administration_tags_export',
        options: ['expose' => true],
        defaults: ['master' => false],
        methods: ['GET']
    )]
    public function tagListExport(
        NameGenerator $nameGenerator,
        TagListCsvExporter $tagListCsvExporter,
        TagTopicRepository $tagTopicRepository,
        TranslatorInterface $translator,
        string $procedureId,
    ): Response {
        try {
            $tagTopics = $tagTopicRepository->findBy(['procedure' => $procedureId], ['createDate' => 'ASC']);
            $csv = $tagListCsvExporter->export($tagTopics);

            $response = new Response($csv);
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Cache-Control', 'no-cache');
            $response->headers->set('Content-Type', 'text/plain; charset=utf-8');

            $filename = $translator->trans('tag.list.export').'-'.Carbon::now('Europe/Berlin')->format('d-m-Y-H:i').'.csv';
            $response->headers->set('Content-Disposition', $nameGenerator->generateDownloadFilename($filename));

            return $response;
        } catch (Exception $e) {
            $this->logger->error('error.export', [$e]);
            $this->getMessageBag()->add('error', 'error.export');

            return $this->redirectToRoute('DemosPlan_statement_administration_tags', ['procedure' => $procedureId]);
        }
    }

    /**
     * Creates a list of Tags for the given procedure by
     * parsing a csv import file.
     *
     * @return RedirectResponse
     *
     * @throws Exception
     */
    #[DplanPermissions('area_admin_statements_tag')]
    #[Route(
        path: '/verfahren/{procedureId}/schlagworte/import/csv',
        name: 'DemosPlan_statement_administration_tags_csv_import',
        options: ['expose' => true],
        defaults: ['master' => false]
    )]
    public function tagListCsvImport(
        FileService $fileService,
        FileUploadService $fileUploadService,
        PermissionsInterface $permissions,
        Request $request,
        StatementHandler $statementHandler,
        TranslatorInterface $translator,
        string $procedureId,
    ): Response {
        $anchor = '';
        $requestPost = $this->transformRequestVariables($request->request->all());
        $requestPost['r_importCsv'] = $fileUploadService->prepareFilesUpload($request, 'r_importCsv');

        // Check if we need to import tags
        if (array_key_exists('r_import', $requestPost)) {
            $this->importTagsOrAddMessage($fileService, $permissions, $statementHandler, $translator, $procedureId, $requestPost['r_importCsv']);
        }

        return $this->redirect(
            $this->generateUrl(
                'DemosPlan_statement_administration_tags',
                ['procedure' => $procedureId]
            ).'#'.$anchor
        );
    }

    private function importTagsOrAddMessage(
        FileService $fileService,
        PermissionsInterface $permissions,
        StatementHandler $statementHandler,
        TranslatorInterface $translator,
        string $procedureId,
        array|string $fileString,
    ): void {
        if ('' === $fileString) {
            $this->getMessageBag()->add('warning', 'explanation.file.noupload');

            return;
        }

        try {
            $fileInfo = $fileService->getFileInfoFromFileString($fileString);
            $result = $statementHandler->importTags($procedureId, $fileService->getFileContentStream($fileInfo));
            $messageKey = $permissions->hasPermission('field_tag_description')
                ? 'explanation.import.topicsAndTags.with.description'
                : 'explanation.import.topicsAndTags';
            $this->getMessageBag()->add('confirm', $messageKey, [
                'count'           => $result['imported'],
                'withDescription' => $result['withDescription'],
            ]);
        } catch (DuplicatedTagTitleException $e) {
            $this->getMessageBag()->add('error', 'error.import.tag.name.taken', ['tagTitle' => $e->getTagTitle(), 'topicName' => $e->getTopic()->getTitle()]);
        } catch (TagImportHeaderExceptionInterface $e) {
            // Thrown by core or by an addon, the user gets the unknown column titles
            $this->addTagImportHeaderMessage($e);
        } catch (TagImportValidationException $e) {
            // The reasons are logged by the import, the user only gets the affected rows
            $this->addTagImportValidationMessage($e);
        } catch (TagImportDescriptionTooLongException $e) {
            $this->addTagImportDescriptionMessage($e, $translator);
        } catch (Exception $e) {
            $this->getMessageBag()->add('error', 'error.tag.add');
            $this->logger->error('error.tag.add', [$e]);
        }
    }

    private function addTagImportValidationMessage(TagImportValidationException $exception): void
    {
        $rowNumbers = $exception->getRowNumbers();

        $this->getMessageBag()->add('error', 'error.import.tag.validation', [
            'count'    => count($rowNumbers),
            'rows'     => implode(', ', $rowNumbers),
            'showRows' => count($rowNumbers) > self::MAX_LISTED_INVALID_IMPORT_ROWS ? 'no' : 'yes',
        ]);
    }

    /**
     * Lists the first too long descriptions, the remaining ones are only counted.
     */
    private function addTagImportDescriptionMessage(
        TagImportDescriptionTooLongException $exception,
        TranslatorInterface $translator,
    ): void {
        $listedErrors = array_slice($exception->getErrors(), 0, self::MAX_LISTED_TOO_LONG_DESCRIPTIONS);
        $entries = array_map(
            static fn (array $error): string => $translator->trans('error.import.tag.description.too.long.entry', [
                'row' => $error['row'],
                'tag' => $error['tag'],
            ]),
            $listedErrors
        );

        $this->getMessageBag()->add('error', 'error.import.tag.description.too.long', [
            'count'   => $exception->getErrorCount(),
            'entries' => implode(', ', $entries),
            'more'    => max(0, $exception->getErrorCount() - self::MAX_LISTED_TOO_LONG_DESCRIPTIONS),
        ]);
    }

    private function addTagImportHeaderMessage(TagImportHeaderExceptionInterface $exception): void
    {
        $validColumns = $this->quoteTagImportTitles($exception->getValidColumnTitles());

        if ($exception->hasNoValidColumnTitles()) {
            $this->getMessageBag()->add('error', 'error.import.tag.header.none', ['validColumns' => $validColumns]);

            return;
        }

        $unknownColumnTitles = $exception->getUnknownColumnTitles();
        $suggestions = [];
        foreach (array_filter($unknownColumnTitles) as $unknownTitle => $suggestedTitle) {
            $suggestions[] = $this->quoteTagImportTitles([(string) $unknownTitle]).' → '
                .$this->quoteTagImportTitles([$suggestedTitle]);
        }

        $this->getMessageBag()->add('error', 'error.import.tag.header.unknown', [
            'count'          => count($unknownColumnTitles),
            'columns'        => $this->quoteTagImportTitles(array_map('strval', array_keys($unknownColumnTitles))),
            'hasSuggestions' => [] === $suggestions ? 'no' : 'yes',
            'suggestions'    => implode(', ', $suggestions),
            'validColumns'   => $validColumns,
        ]);
    }

    /**
     * @param list<string> $titles
     */
    private function quoteTagImportTitles(array $titles): string
    {
        return implode(', ', array_map(static fn (string $title): string => '"'.$title.'"', $titles));
    }
}
