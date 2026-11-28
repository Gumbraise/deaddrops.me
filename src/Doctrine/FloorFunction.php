<?php

namespace App\Doctrine;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * FLOOR(expression) for DQL, used to put drops in the cells of the map clustering grid.
 */
final class FloorFunction extends FunctionNode
{
    public Node|string $simpleArithmeticExpression;

    public function getSql(SqlWalker $sqlWalker): string
    {
        return \sprintf('FLOOR(%s)', $sqlWalker->walkSimpleArithmeticExpression($this->simpleArithmeticExpression));
    }

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->simpleArithmeticExpression = $parser->SimpleArithmeticExpression();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }
}
