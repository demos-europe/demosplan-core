<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Twig\NodeVisitor;

use demosplan\DemosPlanCoreBundle\Twig\Extension\TemplateDelimiterExtension;
use Twig\Environment;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Expression\FilterExpression;
use Twig\Node\Node;
use Twig\Node\Nodes;
use Twig\NodeVisitor\NodeVisitorInterface;
use Twig\TwigFilter;

/**
 * Wraps every html escape filter, including the ones added by autoescaping,
 * so that its output passes through the template delimiter filter.
 */
final readonly class TemplateDelimiterNodeVisitor implements NodeVisitorInterface
{
    private const ESCAPE_FILTERS = ['escape', 'e'];

    private TwigFilter $filter;

    public function __construct()
    {
        $this->filter = new TwigFilter(
            'escape_template_delimiters',
            [TemplateDelimiterExtension::class, 'escapeDelimiters'],
            ['is_safe' => ['html']]
        );
    }

    public function enterNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    public function leaveNode(Node $node, Environment $env): ?Node
    {
        if (!$node instanceof FilterExpression || !$this->isEscapeFilter($node) || 'html' !== $this->getStrategy($node)) {
            return $node;
        }

        return new FilterExpression(
            $node,
            $this->filter,
            new Nodes(),
            $node->getTemplateLine()
        );
    }

    /**
     * Runs after the escaper node visitor (priority 0).
     */
    public function getPriority(): int
    {
        return 10;
    }

    private function isEscapeFilter(FilterExpression $node): bool
    {
        return $node->hasAttribute('twig_callable')
            && in_array($node->getAttribute('twig_callable')->getName(), self::ESCAPE_FILTERS, true);
    }

    private function getStrategy(FilterExpression $node): ?string
    {
        $arguments = $node->getNode('arguments');
        $strategy = null;
        if ($arguments->hasNode('0')) {
            $strategy = $arguments->getNode('0');
        } elseif ($arguments->hasNode('strategy')) {
            $strategy = $arguments->getNode('strategy');
        }

        if (null === $strategy) {
            return 'html';
        }

        return $strategy instanceof ConstantExpression ? $strategy->getAttribute('value') : null;
    }
}
