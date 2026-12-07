<?php
namespace App\Entity;
use App\Repository\SettingRepository;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity(repositoryClass: SettingRepository::class)]
class Setting {
 #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column] private ?int $id=null;
 #[ORM\Column(length:120,unique:true)] private string $name=''; #[ORM\Column(type:'text',nullable:true)] private ?string $value=null;
 public function getId():?int{return $this->id;} public function getName():string{return $this->name;} public function setName(string $v):static{$this->name=$v;return $this;} public function getValue():?string{return $this->value;} public function setValue(?string $v):static{$this->value=$v;return $this;}
}
