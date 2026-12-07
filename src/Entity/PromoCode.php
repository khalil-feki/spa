<?php
namespace App\Entity;
use App\Repository\PromoCodeRepository;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity(repositoryClass: PromoCodeRepository::class)]
class PromoCode {
 #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column] private ?int $id=null;
 #[ORM\Column(length:32,unique:true)] private string $code=''; #[ORM\Column(length:160)] private string $name='';
 #[ORM\Column] private int $discountPercent=0;
 #[ORM\Column(type:'datetime',nullable:true)] private ?\DateTimeInterface $validFrom=null; #[ORM\Column(type:'datetime',nullable:true)] private ?\DateTimeInterface $validUntil=null;
 #[ORM\Column(type:'boolean')] private bool $active=true;
 public function getId():?int{return $this->id;} public function getCode():string{return $this->code;} public function setCode(string $v):static{$this->code=strtoupper(trim($v));return $this;} public function getName():string{return $this->name;} public function setName(string $v):static{$this->name=$v;return $this;} public function getDiscountPercent():int{return $this->discountPercent;} public function setDiscountPercent(int $v):static{if($v<1||$v>100)throw new \InvalidArgumentException('A promo code discount must be between 1 and 100 percent.');$this->discountPercent=$v;return $this;} public function getValidFrom():?\DateTimeInterface{return $this->validFrom;} public function setValidFrom(?\DateTimeInterface $v):static{$this->validFrom=$v;return $this;} public function getValidUntil():?\DateTimeInterface{return $this->validUntil;} public function setValidUntil(?\DateTimeInterface $v):static{$this->validUntil=$v;return $this;} public function isActive():bool{return $this->active;} public function setActive(bool $v):static{$this->active=$v;return $this;}
 public function isValidAt(\DateTimeInterface $now):bool{return $this->active&&$this->discountPercent>0&&(!$this->validFrom||$this->validFrom<=$now)&&(!$this->validUntil||$this->validUntil>=$now);}
}
