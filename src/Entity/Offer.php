<?php
namespace App\Entity;
use App\Repository\OfferRepository;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity(repositoryClass: OfferRepository::class)]
class Offer {
 #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column] private ?int $id=null;
 #[ORM\Column(length:160)] private string $title=''; #[ORM\Column(type:'text',nullable:true)] private ?string $description=null;
 #[ORM\Column(type:'datetime',nullable:true)] private ?\DateTimeInterface $startsAt=null; #[ORM\Column(type:'datetime',nullable:true)] private ?\DateTimeInterface $endsAt=null;
 #[ORM\Column] private int $discountPercent=0;
 #[ORM\Column(type:'boolean')] private bool $active=true;
 public function getId():?int{return $this->id;} public function getTitle():string{return $this->title;} public function setTitle(string $v):static{$this->title=$v;return $this;} public function getDescription():?string{return $this->description;} public function setDescription(?string $v):static{$this->description=$v;return $this;} public function getStartsAt():?\DateTimeInterface{return $this->startsAt;} public function setStartsAt(?\DateTimeInterface $v):static{$this->startsAt=$v;return $this;} public function getEndsAt():?\DateTimeInterface{return $this->endsAt;} public function setEndsAt(?\DateTimeInterface $v):static{$this->endsAt=$v;return $this;} public function getDiscountPercent():int{return $this->discountPercent;} public function setDiscountPercent(int $v):static{if($v<0||$v>100)throw new \InvalidArgumentException('An offer discount must be between 0 and 100 percent.');$this->discountPercent=$v;return $this;} public function isActive():bool{return $this->active;} public function setActive(bool $v):static{$this->active=$v;return $this;}
 public function isValidAt(\DateTimeInterface $now):bool{return $this->active&&$this->discountPercent>0&&(!$this->startsAt||$this->startsAt<=$now)&&(!$this->endsAt||$this->endsAt>=$now);}
}
