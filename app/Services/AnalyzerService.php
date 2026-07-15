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

                /**
                 * Variable Type Inference
                 * contoh:
                 * $customer = new Customer();
                 */
                private $varTypes = [];

                /**
                 * Object Property Mapping
                 * contoh:
                 * $this->customer = new Customer();
                 *
                 * hasil:
                 * customer => Customer
                 */
                private $objectProperties = [];

                public $methods = [];

                private $currentMethod = null;

                public function enterNode(Node $node)
                {
                    /**
                     * =====================================================
                     * METHOD
                     * =====================================================
                     */
                    if ($node instanceof Node\Stmt\ClassMethod) {

                        $this->currentMethod = $node->name->toString();

                        $this->methods[$this->currentMethod] = [
                            'local_access' => 0,
                            'foreign_access' => 0,
                            'foreign_classes' => [],
                            'foreign_access_by_class' => []
                        ];
                    }

                    /**
                     * =====================================================
                     * VARIABLE TYPE INFERENCE
                     * $customer = new Customer();
                     * =====================================================
                     */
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

                    /**
                     * =====================================================
                     * OBJECT PROPERTY DETECTION
                     * $this->customer = new Customer();
                     * =====================================================
                     */
                    if (
                        $node instanceof Assign &&
                        $node->var instanceof Node\Expr\PropertyFetch &&
                        $node->var->var instanceof Node\Expr\Variable &&
                        $node->var->var->name === "this" &&
                        $node->expr instanceof New_ &&
                        $node->expr->class instanceof Name
                    ) {

                        $propertyName = $node->var->name->toString();

                        $className = $node->expr->class->toString();

                        $this->objectProperties[$propertyName] = $className;
                    }

                    /**
                     * =====================================================
                     * PROPERTY ACCESS
                     * =====================================================
                     */
                    if (
                        $node instanceof Node\Expr\PropertyFetch &&
                        $this->currentMethod
                    ) {

                        /**
                         * ----------------------------------------------
                         * CASE 1
                         * $this->name
                         * $this->status
                         * ----------------------------------------------
                         */
                        if ($node->var instanceof Node\Expr\Variable) {

                            $varName = $node->var->name;

                            if ($varName === "this") {

                                $property = $node->name->toString();

                                /**
                                 * Jika property merupakan object,
                                 * jangan dihitung sebagai local access
                                 */
                                if (!isset($this->objectProperties[$property])) {

                                    $this->methods[$this->currentMethod]["local_access"]++;
                                }

                            }

                            /**
                             * $customer->name
                             */
                            else {

                                $this->methods[$this->currentMethod]["foreign_access"]++;

                                $className =
                                    $this->varTypes[$varName]
                                    ?? $varName;

                                $this->methods[$this->currentMethod]["foreign_classes"][$className] = true;

                                if (
                                    !isset(
                                        $this->methods[$this->currentMethod]["foreign_access_by_class"][$className]
                                    )
                                ) {
                                    $this->methods[$this->currentMethod]["foreign_access_by_class"][$className] = 0;
                                }

                                $this->methods[$this->currentMethod]["foreign_access_by_class"][$className]++;
                            }
                        }

                        /**
                         * ----------------------------------------------
                         * CASE 2
                         * $this->customer->name
                         * ----------------------------------------------
                         */
                        elseif (
                            $node->var instanceof Node\Expr\PropertyFetch
                        ) {

                            $parent = $node->var;

                            if (
                                $parent->var instanceof Node\Expr\Variable &&
                                $parent->var->name === "this"
                            ) {

                                $propertyName = $parent->name->toString();

                                $className =
                                    $this->objectProperties[$propertyName]
                                    ?? $propertyName;

                                $this->methods[$this->currentMethod]["foreign_access"]++;

                                $this->methods[$this->currentMethod]["foreign_classes"][$className] = true;

                                if (
                                    !isset(
                                        $this->methods[$this->currentMethod]["foreign_access_by_class"][$className]
                                    )
                                ) {
                                    $this->methods[$this->currentMethod]["foreign_access_by_class"][$className] = 0;
                                }

                                $this->methods[$this->currentMethod]["foreign_access_by_class"][$className]++;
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

            foreach ($visitor->methods as &$method) {
                $method["foreign_classes"] =
                    array_keys($method["foreign_classes"]);
            }

            $results[] = [
                "file" => $fileName,
                "methods" => $visitor->methods
            ];
        }

        return $results;
    }
}