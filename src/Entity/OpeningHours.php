<?php
namespace App\Entity;
use App\Repository\OpeningHoursRepository;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity(repositoryClass: OpeningHoursRepository::class)]
class OpeningHours {
 #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column] private ?int $id=null;
 #[ORM\ManyToOne] #[ORM\JoinColumn(nullable:false)] private ?Etablissement $etablissement=null;
 #[ORM\Column] private int $dayOfWeek=1;
 #[ORM\Column(length:5)] private string $opensAt='09:00';
 #[ORM\Column(length:5)] private string $closesAt='19:00';
 #[ORM\Column(type:'boolean')] private bool $closed=false;
 public function getId():?int{return $this->id;} public function getEtablissement():?Etablissement{return $this->etablissement;} public function setEtablissement(?Etablissement $v):static{$this->etablissement=$v;return $this;} public function getDayOfWeek():int{return $this->dayOfWeek;} public function setDayOfWeek(int $v):static{$this->dayOfWeek=$v;return $this;} public function getOpensAt():string{return $this->opensAt;} public function setOpensAt(string $v):static{$this->opensAt=$v;return $this;} public function getClosesAt():string{return $this->closesAt;} public function setClosesAt(string $v):static{$this->closesAt=$v;return $this;} public function isClosed():bool{return $this->closed;} public function setClosed(bool $v):static{$this->closed=$v;return $this;}
}
