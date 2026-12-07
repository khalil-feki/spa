<?php
namespace App\Entity;
use App\Repository\ClosureRepository;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity(repositoryClass: ClosureRepository::class)]
class Closure {
 #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column] private ?int $id=null;
 #[ORM\ManyToOne] #[ORM\JoinColumn(nullable:false)] private ?Etablissement $etablissement=null;
 #[ORM\Column(type:'date')] private ?\DateTimeInterface $date=null;
 #[ORM\Column(length:160,nullable:true)] private ?string $reason=null;
 public function getId():?int{return $this->id;} public function getEtablissement():?Etablissement{return $this->etablissement;} public function setEtablissement(?Etablissement $v):static{$this->etablissement=$v;return $this;} public function getDate():?\DateTimeInterface{return $this->date;} public function setDate(?\DateTimeInterface $v):static{$this->date=$v;return $this;} public function getReason():?string{return $this->reason;} public function setReason(?string $v):static{$this->reason=$v;return $this;}
}
