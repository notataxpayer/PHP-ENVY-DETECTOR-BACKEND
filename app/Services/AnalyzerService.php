<?php
namespace App\Services;

use PhpParser\Node;
use PhpParser\ParserFactory;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

class AnalyzerService{
    public function analyze($asts)
    {
        $results = [];
        foreach ($asts as $fileData) {
            $fileName = $fileData['file'];
            $ast = $fileData['ast'];

            $visitor = new class extends NodeVisitorAbstract {
                public $methods = [];
                public $currentMethod = null;

                public function enterNode(Node $node){
                    if ($node instanceof Node\Stmt\ClassMethod) {
                        $this->currentMethod = $node->name->toString();

                        $this->methods[$this->currentMethod] = [
                            'local_access' => 0,
                            'foreign_access' => 0,
                            'foreign_classes' => []
                        ];
                    }
                    if ($node instanceof Node\Expr\PropertyFetch && $this->currentMethod) {
                       if($node->var instanceof Node\Expr\Variable) {
                            $varName = $node->var->name;
                            if ($varName === 'this') {
                                // Local Access
                                $this->methods[$this->currentMethod]['local_access']++;
                            } else {
                                // Foreign Access
                                $this->methods[$this->currentMethod]['foreign_access']++;
                                // Simpan nama kelas asing yang diakses
                                $this->methods[$this->currentMethod]['foreign_classes'][$varName] = true;
                            }
                        }
                    }
                }

                public function leaveNode(Node $node){
                    if ($node instanceof Node\Stmt\ClassMethod) {
                        $this->currentMethod = null;
                    }
                }
            };
            $traverser = new NodeTraverser();
            $traverser->addVisitor($visitor);
            $traverser->traverse($ast);

            $results[] = [
                'file' => $fileName,
                'methods' => $visitor->methods
            ];
        }
        foreach ($visitor->methods as &$method) {
            $method['foreign_classes'] = array_keys($method['foreign_classes']);
        }
        return $results;
    }
}