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

                        if ($node->var instanceof Node\Expr\Variable) {

                            $varName = $node->var->name;

                            if ($varName === 'this') {
                                // LOCAL
                                $this->methods[$this->currentMethod]['local_access']++;
                            } else {
                                // FOREIGN
                                $this->methods[$this->currentMethod]['foreign_access']++;

                                // pakai class mapping dari inference, kalau ga ada ya pakai nama variabel (misal: $db->query() jadi classnya "db")
                                $className = $this->varTypes[$varName] ?? $varName;

                                // unique class
                                $this->methods[$this->currentMethod]['foreign_classes'][$className] = true;

                                // count per class
                                if (!isset($this->methods[$this->currentMethod]['foreign_access_by_class'][$className])) {
                                    $this->methods[$this->currentMethod]['foreign_access_by_class'][$className] = 0;
                                }

                                // increment count untuk class ini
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