<?php
namespace App\Entity;
use App\Repository\GiftCardRepository;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity(repositoryClass: GiftCardRepository::class)]
class GiftCard {
 #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column] private ?int $id=null;
 #[ORM\Column(length:32,unique:true)] private string $code='';
 #[ORM\Column] private int $pointsValue=0;
 #[ORM\Column(type:'boolean')] private bool $redeemed=false;
 #[ORM\ManyToOne] private ?User $owner=null;
 public function getId():?int{return $this->id;} public function getCode():string{return $this->code;} public function setCode(string $v):static{$this->code=strtoupper($v);return $this;}
 public function getPointsValue():int{return $this->pointsValue;} public function setPointsValue(int $v):static{$this->pointsValue=max(0,$v);return $this;} public function isRedeemed():bool{return $this->redeemed;} public function setRedeemed(bool $v):static{$this->redeemed=$v;return $this;} public function getOwner():?User{return $this->owner;} public function setOwner(?User $v):static{$this->owner=$v;return $this;}
}
