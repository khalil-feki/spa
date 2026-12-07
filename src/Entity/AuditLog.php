<?php
namespace App\Entity;
use App\Repository\AuditLogRepository;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity(repositoryClass: AuditLogRepository::class)]
class AuditLog {
 #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column] private ?int $id=null;
 #[ORM\Column(length:120)] private string $actor='';
 #[ORM\Column(length:120)] private string $action='';
 #[ORM\Column(type:'text',nullable:true)] private ?string $details=null;
 #[ORM\Column(type:'datetime_immutable')] private \DateTimeImmutable $createdAt;
 public function __construct(){$this->createdAt=new \DateTimeImmutable();}
 public function getId():?int{return $this->id;} public function getActor():string{return $this->actor;} public function setActor(string $v):static{$this->actor=$v;return $this;} public function getAction():string{return $this->action;} public function setAction(string $v):static{$this->action=$v;return $this;} public function getDetails():?string{return $this->details;} public function setDetails(?string $v):static{$this->details=$v;return $this;} public function getCreatedAt():\DateTimeImmutable{return $this->createdAt;}
}
