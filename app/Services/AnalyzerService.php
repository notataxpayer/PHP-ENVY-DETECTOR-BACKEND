<?php

namespace App\Services;

use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;

class AnalyzerService
{
    public function analyze($asts)
    {
        $results = [];

        foreach ($asts as $fileData) {

            $fileName = $fileData['file'];
            $ast = $fileData['ast'];

            $visitor = new class extends NodeVisitorAbstract {

                private $varTypes = [];
                public $methods = [];
                private $currentMethod = null;

                public function enterNode(Node $node)
                {
                    // 🔹 Deteksi method
                    if ($node instanceof Node\Stmt\ClassMethod) {
                        $this->currentMethod = $node->name->toString();

                        $this->methods[$this->currentMethod] = [
                            'local_access' => 0,
                            'foreign_access' => 0,
                            'foreign_classes' => [],
                            'foreign_access_by_class' => []
                        ];
                    }

                    // 🔹 Deteksi assignment (type inference)
                    if (
                        $node instanceof Assign &&
                        $node->var instanceof Node\Expr\Variable &&
                        $node->expr instanceof New_ &&
                        $node->expr->class instanceof Name
                    ) {
                        $varName = $node->var->name;
                        $className = $node->expr->class->toString();

                        $this->varTypes[$varName] = $className;
                    }

                    // 🔹 Deteksi property access
                    if ($node instanceof Node\Expr\PropertyFetch && $this->currentMethod) {

                        /**
                         * CASE 1
                         * $this->name
                         * $this->status
                         * $this->amount
                         */
                        if ($node->var instanceof Node\Expr\Variable) {

                            $varName = $node->var->name;

                            if ($varName === 'this') {

                                /**
                                 * Jangan hitung local access jika property ini
                                 * dipakai sebagai object perantara:
                                 *
                                 * $this->customer->name
                                 * $this->order->price
                                 */
                                if (
                                    !($node->name instanceof Node\Identifier) ||
                                    !in_array(
                                        $node->name->toString(),
                                        ['customer', 'order', 'product', 'user']
                                    )
                                ) {
                                    $this->methods[$this->currentMethod]['local_access']++;
                                }

                            } else {

                                $this->methods[$this->currentMethod]['foreign_access']++;

                                $className = $this->varTypes[$varName] ?? $varName;

                                $this->methods[$this->currentMethod]['foreign_classes'][$className] = true;

                                if (
                                    !isset(
                                        $this->methods[$this->currentMethod]['foreign_access_by_class'][$className]
                                    )
                                ) {
                                    $this->methods[$this->currentMethod]['foreign_access_by_class'][$className] = 0;
                                }

                                $this->methods[$this->currentMethod]['foreign_access_by_class'][$className]++;
                            }
                        }

                        /**
                         * CASE 2
                         * $this->customer->name
                         * $this->order->price
                         */
                        elseif ($node->var instanceof Node\Expr\PropertyFetch) {

                            $parent = $node->var;

                            if (
                                $parent->var instanceof Node\Expr\Variable &&
                                $parent->var->name === 'this'
                            ) {

                                $className = $parent->name->toString();

                                $this->methods[$this->currentMethod]['foreign_access']++;

                                $this->methods[$this->currentMethod]['foreign_classes'][$className] = true;

                                if (
                                    !isset(
                                        $this->methods[$this->currentMethod]['foreign_access_by_class'][$className]
                                    )
                                ) {
                                    $this->methods[$this->currentMethod]['foreign_access_by_class'][$className] = 0;
                                }

                                $this->methods[$this->currentMethod]['foreign_access_by_class'][$className]++;
                            }
                        }
                    }
                }

                public function leaveNode(Node $node)
                {
                    if ($node instanceof Node\Stmt\ClassMethod) {
                        $this->currentMethod = null;
                    }
                }
            };

            $traverser = new NodeTraverser();
            $traverser->addVisitor($visitor);
            $traverser->traverse($ast);

            // FIX: convert foreign_classes jadi array (per file, bukan global)
            foreach ($visitor->methods as &$method) {
                $method['foreign_classes'] = array_keys($method['foreign_classes']);
            }

            $results[] = [
                'file' => $fileName,
                'methods' => $visitor->methods
            ];
        }

        return $results;
    }
}