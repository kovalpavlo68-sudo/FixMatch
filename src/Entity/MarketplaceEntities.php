<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class MarketplaceEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    public function getId(): ?int { return $this->id; }
}

#[ORM\Entity]
#[ORM\Table(name: 'contractor_profile')]
class ContractorProfile extends MarketplaceEntity
{
    #[ORM\OneToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private User $user;
    #[ORM\Column(name: 'display_name', length: 150)] private string $displayName = '';
    #[ORM\Column(type: 'text')] private string $description = '';
    #[ORM\Column(name: 'business_type', length: 20)] private string $businessType = 'individual';
    #[ORM\Column(length: 100)] private string $city = '';
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)] private ?string $latitude = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)] private ?string $longitude = null;
    #[ORM\Column(name: 'service_radius_km', type: 'integer')] private int $serviceRadiusKm = 25;
    #[ORM\Column(name: 'verification_status', length: 20)] private string $verificationStatus = 'pending';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')] private \DateTimeImmutable $updatedAt;
    public function __construct() { $this->createdAt = $this->updatedAt = new \DateTimeImmutable(); }
    public function setUser(User $user): self { $this->user = $user; return $this; }
    public function setDisplayName(string $name): self { $this->displayName = $name; return $this; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }
    public function setCity(string $city): self { $this->city = $city; return $this; }
    public function getDisplayName(): string { return $this->displayName; }
    public function getDescription(): string { return $this->description; }
    public function getCity(): string { return $this->city; }
    public function getUser(): User { return $this->user; }
}

#[ORM\Entity]
#[ORM\Table(name: 'category')]
class Category extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(name: 'parent_id', nullable: true, onDelete: 'SET NULL')]
    private ?self $parent = null;
    #[ORM\Column(length: 150)] private string $name = '';
    #[ORM\Column(length: 160, unique: true)] private string $slug = '';
    #[ORM\Column(type: 'text', nullable: true)] private ?string $description = null;
    #[ORM\Column(name: 'is_active', type: 'boolean')] private bool $active = true;
    public function getName(): string { return $this->name; }
    public function getSlug(): string { return $this->slug; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function setSlug(string $slug): self { $this->slug = $slug; return $this; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
}

#[ORM\Entity]
#[ORM\Table(name: 'service_offer')]
class ServiceOffer extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: ContractorProfile::class)]
    #[ORM\JoinColumn(name: 'contractor_id', nullable: false, onDelete: 'CASCADE')]
    private ContractorProfile $contractor;
    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(name: 'category_id', nullable: false)]
    private Category $category;
    #[ORM\Column(length: 200)] private string $title = '';
    #[ORM\Column(type: 'text')] private string $description = '';
    #[ORM\Column(name: 'price_from', type: 'decimal', precision: 12, scale: 2, nullable: true)] private ?string $priceFrom = null;
    #[ORM\Column(name: 'price_unit', length: 20)] private string $priceUnit = 'service';
    #[ORM\Column(name: 'service_mode', length: 20)] private string $serviceMode = 'both';
    #[ORM\Column(name: 'is_active', type: 'boolean')] private bool $active = true;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')] private \DateTimeImmutable $updatedAt;
    public function __construct() { $this->createdAt = $this->updatedAt = new \DateTimeImmutable(); }
    public function setContractor(ContractorProfile $contractor): self { $this->contractor = $contractor; return $this; }
    public function setCategory(Category $category): self { $this->category = $category; return $this; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }
    public function setPriceFrom(?string $price): self { $this->priceFrom = $price; return $this; }
}

#[ORM\Entity]
#[ORM\Table(name: 'tag')]
class Tag extends MarketplaceEntity
{
    #[ORM\Column(length: 100)] private string $name = '';
    #[ORM\Column(length: 120, unique: true)] private string $slug = '';
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function setSlug(string $slug): self { $this->slug = $slug; return $this; }
}

#[ORM\Entity]
#[ORM\Table(name: 'service_offer_tag')]
class ServiceOfferTag
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: ServiceOffer::class)]
    #[ORM\JoinColumn(name: 'service_offer_id', nullable: false, onDelete: 'CASCADE')]
    private ServiceOffer $serviceOffer;
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Tag::class)]
    #[ORM\JoinColumn(name: 'tag_id', nullable: false, onDelete: 'CASCADE')]
    private Tag $tag;
    public function __construct(ServiceOffer $serviceOffer, Tag $tag) { $this->serviceOffer = $serviceOffer; $this->tag = $tag; }
}

#[ORM\Entity]
#[ORM\Table(name: 'job_request')]
class JobRequest extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'client_id', nullable: false, onDelete: 'CASCADE')]
    private User $client;
    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(name: 'category_id', nullable: false)]
    private Category $category;
    #[ORM\Column(length: 200)] private string $title = '';
    #[ORM\Column(type: 'text')] private string $description = '';
    #[ORM\Column(name: 'budget_min', type: 'decimal', precision: 12, scale: 2, nullable: true)] private ?string $budgetMin = null;
    #[ORM\Column(name: 'budget_max', type: 'decimal', precision: 12, scale: 2, nullable: true)] private ?string $budgetMax = null;
    #[ORM\Column(name: 'is_negotiable', type: 'boolean')] private bool $negotiable = true;
    #[ORM\Column(name: 'location_city', length: 100, nullable: true)] private ?string $locationCity = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)] private ?string $latitude = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)] private ?string $longitude = null;
    #[ORM\Column(name: 'service_mode', length: 20)] private string $serviceMode = 'local';
    #[ORM\Column(length: 20)] private string $urgency = 'flexible';
    #[ORM\Column(type: 'date_immutable', nullable: true)] private ?\DateTimeImmutable $preferredDeadline = null;
    #[ORM\Column(length: 20)] private string $status = 'published';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')] private \DateTimeImmutable $updatedAt;
    public function __construct() { $this->createdAt = $this->updatedAt = new \DateTimeImmutable(); }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getBudgetMin(): ?string { return $this->budgetMin; }
    public function getBudgetMax(): ?string { return $this->budgetMax; }
    public function isNegotiable(): bool { return $this->negotiable; }
    public function getLocationCity(): ?string { return $this->locationCity; }
    public function getServiceMode(): string { return $this->serviceMode; }
    public function getUrgency(): string { return $this->urgency; }
    public function getPreferredDeadline(): ?\DateTimeImmutable { return $this->preferredDeadline; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getClient(): User { return $this->client; }
    public function getCategory(): Category { return $this->category; }
    public function getStatus(): string { return $this->status; }
    public function setClient(User $client): self { $this->client = $client; return $this; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }
    public function setCategory(Category $category): self { $this->category = $category; return $this; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }
    public function setBudgetMin(?string $value): self { $this->budgetMin = $value; return $this; }
    public function setBudgetMax(?string $value): self { $this->budgetMax = $value; return $this; }
    public function setNegotiable(bool $value): self { $this->negotiable = $value; return $this; }
    public function setLocationCity(?string $value): self { $this->locationCity = $value; return $this; }
    public function setServiceMode(string $value): self { $this->serviceMode = $value; return $this; }
    public function setUrgency(string $value): self { $this->urgency = $value; return $this; }
    public function setPreferredDeadline(?\DateTimeImmutable $value): self { $this->preferredDeadline = $value; return $this; }
}

#[ORM\Entity]
#[ORM\Table(name: 'attachment')]
class Attachment extends MarketplaceEntity
{
    #[ORM\Column(name: 'storage_path', length: 500)] private string $storagePath = '';
    #[ORM\Column(name: 'original_name', length: 255)] private string $originalName = '';
    #[ORM\Column(name: 'mime_type', length: 100)] private string $mimeType = '';
    #[ORM\Column(name: 'size_bytes', type: 'bigint')] private int $sizeBytes = 0;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'uploaded_by_id', nullable: false)]
    private User $uploadedBy;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
    public function setStoragePath(string $storagePath): self { $this->storagePath = $storagePath; return $this; }
    public function setOriginalName(string $originalName): self { $this->originalName = $originalName; return $this; }
    public function setMimeType(string $mimeType): self { $this->mimeType = $mimeType; return $this; }
    public function setSizeBytes(int $sizeBytes): self { $this->sizeBytes = $sizeBytes; return $this; }
    public function setUploadedBy(User $uploadedBy): self { $this->uploadedBy = $uploadedBy; return $this; }
    public function getStoragePath(): string { return $this->storagePath; }
    public function getMimeType(): string { return $this->mimeType; }
}

#[ORM\Entity]
#[ORM\Table(name: 'job_attachment')]
class JobAttachment
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: JobRequest::class)]
    #[ORM\JoinColumn(name: 'job_id', nullable: false, onDelete: 'CASCADE')]
    private JobRequest $job;
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Attachment::class)]
    #[ORM\JoinColumn(name: 'attachment_id', nullable: false, onDelete: 'CASCADE')]
    private Attachment $attachment;
}

#[ORM\Entity]
#[ORM\Table(name: 'portfolio_item')]
class PortfolioItem extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: ContractorProfile::class)]
    #[ORM\JoinColumn(name: 'contractor_id', nullable: false, onDelete: 'CASCADE')]
    private ContractorProfile $contractor;
    #[ORM\Column(length: 200)] private string $title = '';
    #[ORM\Column(type: 'text')] private string $description = '';
    #[ORM\Column(name: 'completed_date', type: 'date_immutable', nullable: true)] private ?\DateTimeImmutable $completedDate = null;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
    public function setContractor(ContractorProfile $contractor): self { $this->contractor = $contractor; return $this; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getCompletedDate(): ?\DateTimeImmutable { return $this->completedDate; }
    public function getContractor(): ContractorProfile { return $this->contractor; }
}

#[ORM\Entity]
#[ORM\Table(name: 'portfolio_attachment')]
class PortfolioAttachment
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: PortfolioItem::class)]
    #[ORM\JoinColumn(name: 'portfolio_item_id', nullable: false, onDelete: 'CASCADE')]
    private PortfolioItem $portfolioItem;
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Attachment::class)]
    #[ORM\JoinColumn(name: 'attachment_id', nullable: false, onDelete: 'CASCADE')]
    private Attachment $attachment;
    #[ORM\Column(name: 'image_role', length: 20)] private string $imageRole = 'other';
    #[ORM\Column(name: 'sort_order', type: 'integer')] private int $sortOrder = 0;
    public function setPortfolioItem(PortfolioItem $portfolioItem): self { $this->portfolioItem = $portfolioItem; return $this; }
    public function setAttachment(Attachment $attachment): self { $this->attachment = $attachment; return $this; }
    public function setSortOrder(int $sortOrder): self { $this->sortOrder = $sortOrder; return $this; }
    public function getAttachment(): Attachment { return $this->attachment; }
}

#[ORM\Entity]
#[ORM\Table(name: 'bid', uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_bid_job_contractor', columns: ['job_id', 'contractor_id'])])]
class Bid extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: JobRequest::class)]
    #[ORM\JoinColumn(name: 'job_id', nullable: false, onDelete: 'CASCADE')]
    private JobRequest $job;
    #[ORM\ManyToOne(targetEntity: ContractorProfile::class)]
    #[ORM\JoinColumn(name: 'contractor_id', nullable: false)]
    private ContractorProfile $contractor;
    #[ORM\Column(name: 'proposed_price', type: 'decimal', precision: 12, scale: 2)] private string $proposedPrice = '0.00';
    #[ORM\Column(name: 'proposed_date', type: 'date_immutable', nullable: true)] private ?\DateTimeImmutable $proposedDate = null;
    #[ORM\Column(type: 'text')] private string $message = '';
    #[ORM\Column(length: 20)] private string $status = 'pending';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')] private \DateTimeImmutable $updatedAt;
    public function __construct() { $this->createdAt = $this->updatedAt = new \DateTimeImmutable(); }
    public function setJob(JobRequest $job): self { $this->job = $job; return $this; }
    public function setContractor(ContractorProfile $contractor): self { $this->contractor = $contractor; return $this; }
    public function setProposedPrice(string $price): self { $this->proposedPrice = $price; return $this; }
    public function getProposedPrice(): string { return $this->proposedPrice; }
    public function setProposedDate(?\DateTimeImmutable $date): self { $this->proposedDate = $date; return $this; }
    public function getProposedDate(): ?\DateTimeImmutable { return $this->proposedDate; }
    public function setMessage(string $message): self { $this->message = $message; return $this; }
    public function getMessage(): string { return $this->message; }
}

#[ORM\Entity]
#[ORM\Table(name: '`contract`')]
class Contract extends MarketplaceEntity
{
    #[ORM\OneToOne(targetEntity: JobRequest::class)]
    #[ORM\JoinColumn(name: 'job_id', nullable: false, unique: true)]
    private JobRequest $job;
    #[ORM\OneToOne(targetEntity: Bid::class)]
    #[ORM\JoinColumn(name: 'accepted_bid_id', nullable: false, unique: true)]
    private Bid $acceptedBid;
    #[ORM\Column(name: 'agreed_price', type: 'decimal', precision: 12, scale: 2)] private string $agreedPrice = '0.00';
    #[ORM\Column(name: 'scheduled_date', type: 'date_immutable', nullable: true)] private ?\DateTimeImmutable $scheduledDate = null;
    #[ORM\Column(length: 20)] private string $status = 'active';
    #[ORM\Column(name: 'started_at', type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $startedAt = null;
    #[ORM\Column(name: 'completed_at', type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $completedAt = null;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
}

#[ORM\Entity]
#[ORM\Table(name: 'review')]
class Review extends MarketplaceEntity
{
    #[ORM\OneToOne(targetEntity: Contract::class)]
    #[ORM\JoinColumn(name: 'contract_id', nullable: false, unique: true)]
    private Contract $contract;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'author_id', nullable: false)]
    private User $author;
    #[ORM\Column(type: 'smallint')] private int $rating = 5;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $comment = null;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
}

#[ORM\Entity]
#[ORM\Table(name: 'conversation', uniqueConstraints: [
    new ORM\UniqueConstraint(
        name: 'uniq_conversation_direct_pair',
        columns: ['direct_pair_key'],
    ),
])]
class Conversation extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: JobRequest::class)]
    #[ORM\JoinColumn(name: 'job_id', nullable: true, onDelete: 'CASCADE')]
    private ?JobRequest $job = null;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'client_id', nullable: false)]
    private User $client;
    #[ORM\ManyToOne(targetEntity: ContractorProfile::class)]
    #[ORM\JoinColumn(name: 'contractor_id', nullable: false)]
    private ContractorProfile $contractor;
    #[ORM\Column(name: 'direct_pair_key', length: 100, nullable: true)]
    private ?string $directPairKey = null;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
    public function setJob(?JobRequest $job): self { $this->job = $job; return $this; }
    public function setClient(User $client): self { $this->client = $client; return $this; }
    public function setContractor(ContractorProfile $contractor): self { $this->contractor = $contractor; return $this; }
    public function setDirectPairKey(?string $directPairKey): self { $this->directPairKey = $directPairKey; return $this; }
    public function getJob(): ?JobRequest { return $this->job; }
    public function getClient(): User { return $this->client; }
    public function getContractor(): ContractorProfile { return $this->contractor; }
    public function getDirectPairKey(): ?string { return $this->directPairKey; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}

#[ORM\Entity]
#[ORM\Table(name: 'message')]
class Message extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: Conversation::class)]
    #[ORM\JoinColumn(name: 'conversation_id', nullable: false, onDelete: 'CASCADE')]
    private Conversation $conversation;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'sender_id', nullable: false)]
    private User $sender;
    #[ORM\Column(type: 'text')] private string $content = '';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'read_at', type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $readAt = null;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
    public function setConversation(Conversation $conversation): self { $this->conversation = $conversation; return $this; }
    public function setSender(User $sender): self { $this->sender = $sender; return $this; }
    public function setContent(string $content): self { $this->content = $content; return $this; }
    public function getConversation(): Conversation { return $this->conversation; }
    public function getSender(): User { return $this->sender; }
    public function getContent(): string { return $this->content; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getReadAt(): ?\DateTimeImmutable { return $this->readAt; }
    public function setReadAt(?\DateTimeImmutable $readAt): self { $this->readAt = $readAt; return $this; }
}

#[ORM\Entity]
#[ORM\Table(name: 'notification')]
class Notification extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private User $user;
    #[ORM\Column(length: 50)] private string $type = '';
    #[ORM\Column(length: 200)] private string $title = '';
    #[ORM\Column(type: 'text')] private string $content = '';
    #[ORM\Column(name: 'related_entity_type', length: 50, nullable: true)] private ?string $relatedEntityType = null;
    #[ORM\Column(name: 'related_entity_id', type: 'bigint', nullable: true)] private ?int $relatedEntityId = null;
    #[ORM\Column(name: 'is_read', type: 'boolean')] private bool $isRead = false;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'read_at', type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $readAt = null;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
}

#[ORM\Entity]
#[ORM\Table(name: 'job_status_history')]
class JobStatusHistory extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: JobRequest::class)]
    #[ORM\JoinColumn(name: 'job_id', nullable: false, onDelete: 'CASCADE')]
    private JobRequest $job;
    #[ORM\Column(name: 'old_status', length: 20, nullable: true)] private ?string $oldStatus = null;
    #[ORM\Column(name: 'new_status', length: 20)] private string $newStatus = '';
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'changed_by_id', nullable: false)]
    private User $changedBy;
    #[ORM\Column(name: 'changed_at', type: 'datetime_immutable')] private \DateTimeImmutable $changedAt;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $comment = null;
    public function __construct() { $this->changedAt = new \DateTimeImmutable(); }
}

#[ORM\Entity]
#[ORM\Table(name: 'contract_status_history')]
class ContractStatusHistory extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: Contract::class)]
    #[ORM\JoinColumn(name: 'contract_id', nullable: false, onDelete: 'CASCADE')]
    private Contract $contract;
    #[ORM\Column(name: 'old_status', length: 20, nullable: true)] private ?string $oldStatus = null;
    #[ORM\Column(name: 'new_status', length: 20)] private string $newStatus = '';
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'changed_by_id', nullable: false)]
    private User $changedBy;
    #[ORM\Column(name: 'changed_at', type: 'datetime_immutable')] private \DateTimeImmutable $changedAt;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $comment = null;
    public function __construct() { $this->changedAt = new \DateTimeImmutable(); }
}

#[ORM\Entity]
#[ORM\Table(name: 'contractor_verification')]
class ContractorVerification extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: ContractorProfile::class)]
    #[ORM\JoinColumn(name: 'contractor_id', nullable: false, onDelete: 'CASCADE')]
    private ContractorProfile $contractor;
    #[ORM\Column(length: 20)] private string $status = 'pending';
    #[ORM\Column(name: 'verification_type', length: 50)] private string $verificationType = '';
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'verified_by_id', nullable: true)]
    private ?User $verifiedBy = null;
    #[ORM\Column(name: 'submitted_at', type: 'datetime_immutable')] private \DateTimeImmutable $submittedAt;
    #[ORM\Column(name: 'verified_at', type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $verifiedAt = null;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $notes = null;
    public function __construct() { $this->submittedAt = new \DateTimeImmutable(); }
}

#[ORM\Entity]
#[ORM\Table(name: 'report')]
class Report extends MarketplaceEntity
{
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'reporter_id', nullable: false)]
    private User $reporter;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'reported_user_id', nullable: true)]
    private ?User $reportedUser = null;
    #[ORM\ManyToOne(targetEntity: JobRequest::class)]
    #[ORM\JoinColumn(name: 'job_id', nullable: true)]
    private ?JobRequest $job = null;
    #[ORM\Column(length: 100)] private string $reason = '';
    #[ORM\Column(type: 'text')] private string $description = '';
    #[ORM\Column(length: 20)] private string $status = 'new';
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'resolved_by_id', nullable: true)]
    private ?User $resolvedBy = null;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'resolved_at', type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $resolvedAt = null;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
}
