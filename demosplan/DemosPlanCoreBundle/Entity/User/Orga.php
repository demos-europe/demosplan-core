<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Entity\User;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\AddressBookEntryInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\AddressInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\BrandingInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\CustomerInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\DepartmentInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\FileInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\InstitutionTagInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\MasterToebInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaStatusInCustomerInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaTypeInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\ProcedureInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\SlugInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\UserInterface;
use demosplan\DemosPlanCoreBundle\CustomField\CustomFieldValuesList;
use demosplan\DemosPlanCoreBundle\Doctrine\Generator\UuidV4Generator;
use demosplan\DemosPlanCoreBundle\Entity\Branding;
use demosplan\DemosPlanCoreBundle\Entity\File;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Slug;
use demosplan\DemosPlanCoreBundle\Entity\SluggedEntity;
use demosplan\DemosPlanCoreBundle\Repository\OrgaRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Illuminate\Support\Collection as IlluminateCollection;
use Stringable;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: '_orga')]
#[ORM\UniqueConstraint(name: '_o_gw_id', columns: ['_o_gw_id'])]
#[ORM\Entity(repositoryClass: OrgaRepository::class)]
class Orga extends SluggedEntity implements OrgaInterface, Stringable
{
    /**
     * Data key and API attribute name of the two-factor requirement.
     */
    final public const TWO_FACTOR_REQUIRED = 'twoFactorRequired';

    /**
     * @var string|null
     */
    #[ORM\Column(name: '_o_id', type: 'string', length: 36, options: ['fixed' => true])]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidV4Generator::class)]
    protected $id;

    /**
     * @var Collection<int, SlugInterface>
     */
    #[ORM\JoinTable(
        name: 'orga_slug',
        joinColumns: [new ORM\JoinColumn(name: 'o_id', referencedColumnName: '_o_id')],
        inverseJoinColumns: [new ORM\JoinColumn(name: 's_id', referencedColumnName: 'id')]
    )]
    #[ORM\ManyToMany(targetEntity: Slug::class, cascade: ['persist'])]
    protected $slugs;
    /**
     * @var string|null
     */
    #[ORM\Column(name: '_o_name', type: 'string', length: 255, nullable: true)]
    protected $name;
    /**
     * Official name as delivered by the identity provider (Keycloak). Read-only for users.
     * NULL = not synced yet. {@link $name} is the user-editable display name.
     */
    #[ORM\Column(name: '_o_name_technical', type: 'string', length: 255, nullable: true)]
    private ?string $technicalName = null;
    /**
     * @var string|null
     */
    #[ORM\Column(name: '_o_gateway_name', type: 'string', length: 255, nullable: true)]
    protected $gatewayName = '';
    /**
     * @var string|null
     */
    #[ORM\Column(name: '_o_code', type: 'string', length: 128, nullable: true)]
    protected $code;
    /**
     * @var DateTime
     */
    #[ORM\Column(name: '_o_created_date', type: 'datetime', nullable: false)]
    #[Gedmo\Timestampable(on: 'create')]
    protected $createdDate;
    /**
     * @var DateTime
     */
    #[ORM\Column(name: '_o_modified_date', type: 'datetime', nullable: false)]
    #[Gedmo\Timestampable(on: 'update')]
    protected $modifiedDate;
    /**
     * Comma separated list of cc-Email addresses.
     *
     * @var string|null
     */
    #[ORM\Column(name: '_o_cc_email2', type: 'string', length: 4096, nullable: true)]
    protected $ccEmail2;
    /**
     * This E-mail is used as "Koordinatoremail der Fachbehörden".
     *
     * @var string|null
     */
    #[Assert\Email(message: 'email.address.invalid')]
    #[ORM\Column(name: '_o_email_reviewer_admin', type: 'string', length: 4096, nullable: true)]
    protected $emailReviewerAdmin;
    /**
     * @var bool
     */
    #[ORM\Column(name: '_o_deleted', type: 'boolean', nullable: false, options: ['default' => false])]
    protected $deleted = false;
    /**
     * @var bool
     */
    #[ORM\Column(name: '_o_showname', type: 'boolean', nullable: false, options: ['default' => false])]
    protected $showname = false;
    /**
     * @var bool
     *           Is this orga listed in public toeb list
     *
     * @deprecated moved per-customer to {@link OrgaStatusInCustomer::$showlist}; use
     *             {@link getShowlistForCustomer()} for the current-customer value. Retained for the
     *             transition dual-write until the column is dropped.
     */
    #[ORM\Column(name: '_o_showlist', type: 'boolean', nullable: false, options: ['default' => false])]
    protected $showlist = true;
    /**
     * Forces every user of this orga to log in with a second factor.
     */
    #[ORM\Column(name: '_o_two_factor_required', type: 'boolean', nullable: false, options: ['default' => false])]
    protected bool $twoFactorRequired = false;
    /**
     * @var string|null
     */
    #[ORM\Column(name: '_o_gw_id', type: 'string', length: 250, nullable: true)]
    protected $gwId;
    /**
     * @var string|null
     */
    #[ORM\Column(name: '_o_competence', type: 'text', length: 65535, nullable: true)]
    protected $competence;
    /**
     * In case of this organisation is a public agency and is in use, logically this property
     * will be filled.
     * Beteiligungsemail - "Sie erhalten Benachrichtigungen an diese Adresse bezüglich Ihrer Stellungnahme(n).".
     *
     * @var string|null
     */
    #[Assert\Email(message: 'email.address.invalid')]
    #[ORM\Column(name: '_o_email2', type: 'string', length: 364, nullable: true)]
    protected $email2;
    /**
     * @var string|null
     */
    #[ORM\Column(name: '_o_contact_person', type: 'string', length: 256, nullable: true)]
    protected $contactPerson;
    /**
     * @var int|null This is currently nullable, but we're phasing that out. Eventually, it should
     *               not be nullable. This is why the setter requires an non-nullable int.
     */
    #[ORM\Column(name: '_o_paper_copy', type: 'integer', length: 2, nullable: true, options: ['unsigned' => true])]
    protected $paperCopy;
    /**
     * @var string|null
     */
    #[ORM\Column(name: '_o_paper_copy_spec', type: 'string', length: 4096, nullable: true)]
    protected $paperCopySpec;
    /**
     * @var Collection<int, AddressInterface>
     */
    #[Assert\All([new Assert\Type(type: 'demosplan\DemosPlanCoreBundle\Entity\User\Address')])]
    #[Assert\Type(type: Collection::class)]
    #[ORM\JoinTable(
        name: '_orga_addresses_doctrine',
        joinColumns: [new ORM\JoinColumn(name: '_o_id', referencedColumnName: '_o_id', onDelete: 'cascade')],
        inverseJoinColumns: [new ORM\JoinColumn(name: '_a_id', referencedColumnName: '_a_id', onDelete: 'cascade')]
    )]
    #[ORM\ManyToMany(targetEntity: Address::class, cascade: ['persist'])]
    protected $addresses;
    /**
     * $customers not mapped to a Table because they are now retrieved from {@link Orga::$statusInCustomers}.
     *
     * @var Collection
     */
    protected $customers;
    /**
     * Virtuelle Eigenschaft, den Wert der Adresse ausgibt.
     *
     * @var string
     */
    protected $street;
    /**
     * Virtuelle Eigenschaft, den Wert der Adresse ausgibt.
     *
     * @var string
     */
    protected $postalcode;
    /**
     * Virtuelle Eigenschaft, den Wert der Adresse ausgibt.
     *
     * @var string
     */
    protected $city;
    /**
     * Virtuelle Eigenschaft, den Wert der Adresse ausgibt.
     *
     * @var string
     */
    protected $phone;
    /**
     * Data privacy protection setting of the orga which is displayed as legal requirement on the website.
     *
     * @see https://yaits.demos-deutschland.de/w/demosplan/functions/impressum/ Wiki: Impressum / Datenschutz
     *
     * @var string
     */
    #[ORM\Column(name: 'data_protection', type: 'text', length: 65535, nullable: false)]
    protected $dataProtection = '';
    /**
     * Data privacy protection setting of the orga which is displayed as legal requirement on the website.
     *
     * @see https://yaits.demos-deutschland.de/w/demosplan/functions/impressum/ Wiki: Impressum / Datenschutz
     *
     * @var string
     */
    #[ORM\Column(name: 'imprint', type: 'text', length: 65535, nullable: false)]
    protected $imprint = '';
    /**
     * @var ArrayCollection array[]
     */
    protected $notifications;
    /**
     * Aus Legacygründen wird dies als Many-to-Many-Association modelliert, damit das DB-Schema erhalten bleibt
     * Fachlich ist es derzeit eine One-to-Many-Association.
     *
     * @var Collection<int, UserInterface>
     */
    #[ORM\JoinTable(
        name: '_orga_users_doctrine',
        joinColumns: [new ORM\JoinColumn(name: '_o_id', referencedColumnName: '_o_id', onDelete: 'RESTRICT')],
        inverseJoinColumns: [new ORM\JoinColumn(name: '_u_id', referencedColumnName: '_u_id', onDelete: 'RESTRICT')]
    )]
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'orga', cascade: ['persist'])]
    protected $users;
    /**
     * Aus Legacygründen wird dies als Many-to-Many-Association modelliert, damit das DB-Schema erhalten bleibt
     * Fachlich ist es derzeit eine One-to-Many-Association.
     *
     * @var Collection<int, DepartmentInterface>
     */
    #[ORM\JoinTable(
        name: '_orga_departments_doctrine',
        joinColumns: [new ORM\JoinColumn(name: '_o_id', referencedColumnName: '_o_id', onDelete: 'RESTRICT')],
        inverseJoinColumns: [new ORM\JoinColumn(name: '_d_id', referencedColumnName: '_d_id', onDelete: 'RESTRICT')]
    )]
    #[ORM\ManyToMany(targetEntity: Department::class, inversedBy: 'orgas', cascade: ['persist', 'all'])]
    protected $departments;
    /**
     ** @var Collection<int, Procedure>
     */
    #[ORM\OneToMany(targetEntity: Procedure::class, mappedBy: 'orga')]
    protected $procedures;
    /**
     * @var Collection<int, Procedure>
     */
    #[ORM\ManyToMany(targetEntity: Procedure::class, mappedBy: 'organisation')]
    protected $procedureInvitations;
    /**
     * Virtual property for statement submissionType saved in Settings.
     *
     * @var string
     */
    protected $submissionType = self::STATEMENT_SUBMISSION_TYPE_DEFAULT;
    /**
     * @var Collection<int, AddressBookEntryInterface>
     *                                                 One organisation has many address book entries. This is the inverse side.
     */
    #[ORM\OneToMany(targetEntity: AddressBookEntry::class, mappedBy: 'organisation')]
    protected $addressBookEntries;
    /**
     * @var Collection<int, OrgaStatusInCustomerInterface>
     */
    #[ORM\OneToMany(targetEntity: OrgaStatusInCustomer::class, mappedBy: 'orga', cascade: ['persist'])]
    protected $statusInCustomers;
    /**
     * @var MasterToebInterface|null
     */
    #[ORM\OneToOne(targetEntity: MasterToeb::class, mappedBy: 'orga')]
    protected $masterToeb;
    /**
     * @var BrandingInterface|null
     */
    #[ORM\OneToOne(targetEntity: Branding::class, cascade: ['persist', 'remove'])]
    protected $branding;
    /**
     * The {@link Procedure} entities this organisation (if a planning agency) is allowed to administrate.
     *
     * @var Collection<int, ProcedureInterface>
     */
    #[ORM\ManyToMany(targetEntity: Procedure::class, mappedBy: 'planningOffices')]
    protected $administratableProcedures;
    /**
     * @var Collection<int,InstitutionTagInterface>
     */
    #[ORM\JoinTable(
        joinColumns: [new ORM\JoinColumn(referencedColumnName: '_o_id', onDelete: 'CASCADE')],
        inverseJoinColumns: [new ORM\JoinColumn(referencedColumnName: 'id', onDelete: 'CASCADE')]
    )]
    #[ORM\ManyToMany(targetEntity: InstitutionTag::class, inversedBy: 'taggedInstitutions', cascade: ['persist', 'remove'])]
    protected $assignedTags;

    #[ORM\Column(type: 'dplan.custom_fields_value', nullable: true)]
    private ?CustomFieldValuesList $customFields = null;

    /**
     * Explicitly chosen AI mode, NULL = no explicit choice. Validity is checked at runtime against
     * the providers registered by addons, see AiModeResolver.
     */
    #[ORM\Column(name: 'ai_mode', type: 'string', length: 32, nullable: true)]
    private ?string $aiMode = null;

    public function __construct()
    {
        $this->addressBookEntries = new ArrayCollection();
        $this->addresses = new ArrayCollection();
        $this->customers = new ArrayCollection();
        $this->departments = new ArrayCollection();
        $this->notifications = new ArrayCollection();
        $this->procedures = new ArrayCollection();
        $this->slugs = new ArrayCollection();
        $this->statusInCustomers = new ArrayCollection();
        $this->users = new ArrayCollection();
        $this->administratableProcedures = new ArrayCollection();
        $this->assignedTags = new ArrayCollection();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(string $id): self
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @deprecated use {@link Orga::getId()} instead
     */
    public function getIdent(): ?string
    {
        return $this->getId();
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getTechnicalName(): ?string
    {
        return $this->technicalName;
    }

    public function setTechnicalName(?string $technicalName): self
    {
        $this->technicalName = $technicalName;

        return $this;
    }

    public function getNameLegal(): ?string
    {
        return $this->getName();
    }

    public function getGatewayName(): ?string
    {
        return $this->gatewayName;
    }

    public function setGatewayName(?string $gatewayName): self
    {
        $this->gatewayName = $gatewayName;

        return $this;
    }

    public function setCode(?string $code): self
    {
        $this->code = $code;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    /**
     * @param DateTime|DateTimeImmutable $createdDate
     */
    public function setCreatedDate(DateTimeInterface $createdDate): self
    {
        $this->createdDate = $createdDate;

        return $this;
    }

    /**
     * @return DateTime|DateTimeImmutable
     */
    public function getCreatedDate(): DateTimeInterface
    {
        return $this->createdDate;
    }

    /**
     * @param DateTime|DateTimeImmutable $modifiedDate
     */
    public function setModifiedDate(DateTimeInterface $modifiedDate): self
    {
        $this->modifiedDate = $modifiedDate;

        return $this;
    }

    /**
     * @return DateTime|DateTimeImmutable
     */
    public function getModifiedDate(): DateTimeInterface
    {
        return $this->modifiedDate;
    }

    public function getCcEmail2(): ?string
    {
        return $this->ccEmail2;
    }

    public function setCcEmail2(?string $ccEmail2): self
    {
        $this->ccEmail2 = $ccEmail2;

        return $this;
    }

    public function getEmailReviewerAdmin(): ?string
    {
        return $this->emailReviewerAdmin;
    }

    public function setEmailReviewerAdmin(?string $emailReviewerAdmin): self
    {
        $this->emailReviewerAdmin = $emailReviewerAdmin;

        return $this;
    }

    public function setDeleted(bool $deleted): self
    {
        $this->deleted = $deleted;

        return $this;
    }

    public function getDeleted(): bool
    {
        return $this->deleted;
    }

    public function isDeleted(): bool
    {
        return $this->getDeleted();
    }

    public function setShowname(bool $showname): self
    {
        $this->showname = $showname;

        return $this;
    }

    public function getShowname(): bool
    {
        return $this->showname;
    }

    public function isShowname(): bool
    {
        return $this->getShowname();
    }

    public function setShowlist(bool $showlist): self
    {
        $this->showlist = $showlist;

        return $this;
    }

    public function getShowlist(): bool
    {
        return $this->showlist;
    }

    public function isShowlist(): bool
    {
        return $this->getShowlist();
    }

    public function isTwoFactorRequired(): bool
    {
        return $this->twoFactorRequired;
    }

    public function setTwoFactorRequired(bool $twoFactorRequired): self
    {
        $this->twoFactorRequired = $twoFactorRequired;

        return $this;
    }

    /**
     * Returns the per-customer {@link OrgaStatusInCustomer::$showlist} value for the given customer.
     *
     * An orga may hold one status row per orgaType within a customer, but `showlist` is a single
     * per-customer decision: {@link OrgaRepository::updateShowlistForCustomer()} writes every row of
     * the customer, and {@link Orga::addCustomerAndOrgaType()} makes new rows inherit the value, so
     * the rows do not diverge. The PUBLIC_AGENCY row is preferred as the canonical one because it is
     * the grain {@link InvitablePublicAgencyResourceType} filters on; any other row of the customer
     * is used for orgas that hold no PUBLIC_AGENCY row.
     *
     * Defaults to `false` when the orga has no status row in that customer at all, matching the
     * query paths which inner-join `statusInCustomers` and exclude such orgas entirely. Used as the
     * backing value of the {@link OrgaResourceType::$showlist} attribute, read per current customer.
     */
    public function getShowlistForCustomer(CustomerInterface $customer): bool
    {
        $statusesInCustomer = $this->getStatusesInCustomer($customer);
        if ([] === $statusesInCustomer) {
            return false;
        }

        foreach ($statusesInCustomer as $statusInCustomer) {
            if (OrgaTypeInterface::PUBLIC_AGENCY === $statusInCustomer->getOrgaType()->getName()) {
                return $statusInCustomer->getShowlist();
            }
        }

        return reset($statusesInCustomer)->getShowlist();
    }

    /**
     * Returns all status rows the orga holds in the given customer — one per orgaType.
     *
     * Compares by id rather than identity to stay correct for detached or session-deserialized
     * customers (the Doctrine identity map is only reliable within a request).
     *
     * @return list<OrgaStatusInCustomer>
     */
    public function getStatusesInCustomer(CustomerInterface $customer): array
    {
        $customerId = $customer->getId();
        $statusesInCustomer = [];
        /** @var OrgaStatusInCustomer $statusInCustomer */
        foreach ($this->getStatusInCustomers() as $statusInCustomer) {
            if ($customerId === $statusInCustomer->getCustomer()->getId()) {
                $statusesInCustomer[] = $statusInCustomer;
            }
        }

        return $statusesInCustomer;
    }

    public function setGwId(?string $gwId): self
    {
        $this->gwId = $gwId;

        return $this;
    }

    public function getGwId(): ?string
    {
        return $this->gwId;
    }

    public function setCompetence(?string $competence): self
    {
        $this->competence = $competence;

        return $this;
    }

    public function getCompetence(): ?string
    {
        return $this->competence;
    }

    public function setEmail2(?string $email2): self
    {
        $this->email2 = $email2;

        return $this;
    }

    public function getEmail2(): ?string
    {
        return $this->email2;
    }

    /**
     * todo: Please note that, ideally, if a string is returned, it should be a valid
     *       email address. However, currently, this is not the case. It may be an empty
     *       string, a single hyphen or an untrimmed email addresses as well. Code
     *       adjustments and database migrations would be needed to fix this.
     */
    public function getParticipationEmail(): ?string
    {
        return $this->getEmail2();
    }

    public function setParticipationEmail(string $emailAddress): self
    {
        return $this->setEmail2($emailAddress);
    }

    public function getContactPerson(): ?string
    {
        return $this->contactPerson;
    }

    public function setContactPerson(?string $contactPerson): self
    {
        $this->contactPerson = $contactPerson;

        return $this;
    }

    public function setPaperCopy(int $paperCopy): self
    {
        $this->paperCopy = $paperCopy;

        return $this;
    }

    public function getPaperCopy(): ?int
    {
        return $this->paperCopy;
    }

    public function setPaperCopySpec(?string $paperCopySpec): self
    {
        $this->paperCopySpec = $paperCopySpec;

        return $this;
    }

    public function getPaperCopySpec(): ?string
    {
        return $this->paperCopySpec;
    }

    /**
     * @param string $subdomain
     *
     * @return OrgaType[]
     */
    public function getOrgaTypes($subdomain = '', bool $acceptedOnly = false): array
    {
        $orgaTypes = [];
        /** @var OrgaStatusInCustomer $customerOrgaTypes */
        foreach ($this->getStatusInCustomers() as $customerOrgaTypes) {
            $customer = $customerOrgaTypes->getCustomer();
            if ($subdomain === $customer->getSubdomain()) {
                if ($acceptedOnly && OrgaStatusInCustomer::STATUS_ACCEPTED !== $customerOrgaTypes->getStatus()) {
                    continue;
                }
                $orgaTypes[] = $customerOrgaTypes->getOrgaType();
            }
        }

        return $orgaTypes;
    }

    /**
     * @param string $subdomain
     *
     * @return string[]
     */
    public function getTypes($subdomain = '', bool $acceptedOnly = false): array
    {
        $orgaTypeNames = [];
        $orgaTypes = $this->getOrgaTypes($subdomain, $acceptedOnly);
        foreach ($orgaTypes as $orgaType) {
            if ($orgaType instanceof OrgaType) {
                $orgaTypeNames[] = $orgaType->getName();
            }
        }

        return $orgaTypeNames;
    }

    /**
     * @return Collection<int, Address>
     */
    public function getAddresses(): Collection
    {
        return $this->addresses;
    }

    /**
     * @param AddressInterface[] $addresses
     */
    public function setAddresses(array $addresses): self
    {
        $this->addresses->clear();
        $this->addresses = new ArrayCollection($addresses);

        return $this;
    }

    /**
     * @return Address|false note that the return types of first() are the object or false
     */
    public function getAddress()
    {
        return $this->addresses->first();
    }

    public function addAddress(AddressInterface $address): self
    {
        $this->addresses->add($address);

        return $this;
    }

    /**
     * @return string can be street (string) or empty string
     */
    public function getStreet(): string
    {
        if ($this->addresses instanceof Collection && false !== $this->addresses->first()) {
            return $this->addresses->first()->getStreet() ?? '';
        }

        return '';
    }

    public function setStreet($street): self
    {
        $this->setAddressValue('street', $street);

        return $this;
    }

    public function getAddressExtension(): string
    {
        if ($this->addresses instanceof Collection && false !== $this->addresses->first()) {
            return $this->addresses->first()->getStreet1() ?? '';
        }

        return '';
    }

    public function setAddressExtension($addressExtension): self
    {
        $this->setAddressValue('street1', $addressExtension);

        return $this;
    }

    public function getHouseNumber(): string
    {
        if ($this->addresses instanceof Collection && false !== $this->addresses->first()) {
            return $this->addresses->first()->getHouseNumber() ?? '';
        }

        return '';
    }

    public function setHouseNumber($houseNumber): self
    {
        $this->setAddressValue('houseNumber', $houseNumber);

        return $this;
    }

    public function getState(): string
    {
        if ($this->addresses instanceof Collection && false !== $this->addresses->first()) {
            return $this->addresses->first()->getState() ?? '';
        }

        return '';
    }

    public function setState($state): self
    {
        $this->setAddressValue('state', $state);

        return $this;
    }

    public function getFax()
    {
        if ($this->addresses instanceof Collection && false !== $this->addresses->first()) {
            return $this->addresses->first()->getFax();
        }

        return '';
    }

    /**
     * @param string $fax
     */
    public function setFax($fax): self
    {
        $this->setAddressValue('fax', $fax);

        return $this;
    }

    public function getPostalcode(): string
    {
        if ($this->addresses instanceof Collection && false !== $this->addresses->first()) {
            return $this->addresses->first()->getPostalcode() ?? '';
        }

        return '';
    }

    /**
     * @param string $postalcode
     */
    public function setPostalcode($postalcode): self
    {
        $this->setAddressValue('postalcode', $postalcode);

        return $this;
    }

    public function getCity()
    {
        if ($this->addresses instanceof Collection && false !== $this->addresses->first()) {
            return $this->addresses->first()->getCity();
        }

        return '';
    }

    /**
     * @param string $city
     */
    public function setCity($city): self
    {
        $this->setAddressValue('city', $city);

        return $this;
    }

    public function getPhone(): string
    {
        if ($this->addresses instanceof Collection && false !== $this->addresses->first()) {
            return $this->addresses->first()->getPhone() ?? '';
        }

        return '';
    }

    /**
     * @param string $phone
     */
    public function setPhone($phone): self
    {
        $this->setAddressValue('phone', $phone);

        return $this;
    }

    public function getDataProtection(): string
    {
        return $this->dataProtection;
    }

    public function setDataProtection(string $dataProtection): self
    {
        $this->dataProtection = $dataProtection;

        return $this;
    }

    public function getImprint(): string
    {
        return $this->imprint;
    }

    public function setImprint(string $imprint): self
    {
        $this->imprint = $imprint;

        return $this;
    }

    public function addAdministratableProcedure(ProcedureInterface $procedure): bool
    {
        $alreadyPresent = $this->administratableProcedures->contains($procedure);
        if (!$alreadyPresent) {
            $this->administratableProcedures->add($procedure);
        }

        return !$alreadyPresent;
    }

    /**
     * @return Collection<int, Procedure>
     */
    public function getAdministratableProcedures(): Collection
    {
        return $this->administratableProcedures;
    }

    /**
     * Save single Value in associated Address.
     */
    protected function setAddressValue($key, $value): self
    {
        $method = 'set'.ucfirst((string) $key);
        $address = $this->addresses->first();
        if (!$address instanceof Address) {
            $address = new Address();
        }
        if (method_exists($address, $method)) {
            $address->$method($value);
            $this->setAddresses([$address]);
        }

        return $this;
    }

    public function getNotifications(): array
    {
        if ($this->notifications instanceof Collection) {
            return $this->notifications->toArray();
        }

        return [];
    }

    /**
     * @param array $notifications
     */
    public function setNotifications($notifications): self
    {
        $this->notifications = new ArrayCollection($notifications);

        return $this;
    }

    public function addNotification($notification): self
    {
        $this->notifications->add($notification);

        return $this;
    }

    /**
     * @return ArrayCollection|IlluminateCollection
     */
    public function getAllUsers()
    {
        return $this->users;
    }

    public function getUsers(): IlluminateCollection
    {
        /** @var User[] $allUser */
        $allUser = $this->users;
        $notDeletedUser = collect([]);

        foreach ($allUser as $user) {
            if (!$user->isDeleted()) {
                $notDeletedUser->push($user);
            }
        }

        return $notDeletedUser;
    }

    /**
     * True if at least one of the users of this organisation is not deleted and holds an institution role
     * ({@see User::PUBLIC_AGENCY_ROLES}) in the current customer.
     */
    public function hasActiveInstitutionUsers(): bool
    {
        return $this->getUsers()->contains(static fn (User $user): bool => $user->isPublicAgency());
    }

    /**
     * @param array<int,UserInterface> $users
     */
    public function setUsers($users): self
    {
        $this->users = new ArrayCollection($users);

        return $this;
    }

    public function addUser(UserInterface $user): self
    {
        if ($this->users instanceof Collection) {
            if (!$this->users->contains($user)) {
                $this->users->add($user);
            }
        } else {
            $this->users = new ArrayCollection([$user]);
        }
        $user->setOrga($this);

        return $this;
    }

    public function removeUser(UserInterface $user): self
    {
        if ($this->users instanceof Collection) {
            $this->users->removeElement($user);
        }
        $user->unsetOrgas();

        return $this;
    }

    /**
     * Add a user to this organisation's users collection without calling setOrga().
     * Use this for multi-organisation sync where the user's orga collection must not be overwritten.
     */
    public function linkUser(UserInterface $user): self
    {
        if ($this->users instanceof Collection) {
            if (!$this->users->contains($user)) {
                $this->users->add($user);
            }
        } else {
            $this->users = new ArrayCollection([$user]);
        }

        return $this;
    }

    /**
     * Remove a user from this organisation's users collection without calling unsetOrgas().
     * Use this for multi-organisation sync where the user's orga collection must not be cleared.
     */
    public function unlinkUser(UserInterface $user): self
    {
        if ($this->users instanceof Collection) {
            $this->users->removeElement($user);
        }

        return $this;
    }

    public function getDepartments(): IlluminateCollection
    {
        $nonDeletedDepartments = $this->departments->filter(
            static fn (Department $department) => !$department->isDeleted()
        );
        // reset keys to start from 0
        $nonDeletedDepartments = array_values($nonDeletedDepartments->toArray());

        // @improve T14508
        // you may want to change the return type, but if you do then adjust the callers as well
        // where necessary
        return collect($nonDeletedDepartments);
    }

    /**
     * @param array<int,DepartmentInterface> $departments
     */
    public function setDepartments($departments): self
    {
        $this->departments = new ArrayCollection($departments);

        return $this;
    }

    /**
     * Add department to this Organisation.
     */
    public function addDepartment(DepartmentInterface $department): self
    {
        if ($this->departments instanceof Collection) {
            if (!$this->departments->contains($department)) {
                $this->departments->add($department);
                $department->addOrga($this);
            }
        } else {
            $this->departments = new ArrayCollection([$department]);
            $department->addOrga($this);
        }

        return $this;
    }

    public function getProcedures(): ArrayCollection|Collection
    {
        return $this->procedures;
    }

    public function setProcedures($procedures): self
    {
        $this->procedures = $procedures;

        return $this;
    }

    public function getSubmissionType(): string
    {
        return $this->submissionType;
    }

    public function setSubmissionType(string $submissionType): self
    {
        $this->submissionType = $submissionType;

        return $this;
    }

    // @improve T12377
    /**
     * @return IlluminateCollection[User]
     */
    public function getAllUsersOfDepartments()
    {
        $users = collect([]);

        /** @var IlluminateCollection<int, Department> $departments */
        $departments = $this->getDepartments();
        foreach ($departments as $department) {
            $users = $users->merge($department->getUsers());
        }

        // in case of some users are not attached to a department of this organisation
        $users = $users->merge($this->getUsers());

        return $users->unique();
    }

    public function getAddressBookEntries(): Collection
    {
        return $this->addressBookEntries;
    }

    /**
     * @param AddressBookEntryInterface[] $addressBookEntries
     */
    public function setAddressBookEntries(array $addressBookEntries): self
    {
        $this->addressBookEntries = $addressBookEntries;

        return $this;
    }

    public function addAddressBookEntry(AddressBookEntryInterface $addressBookEntry): bool
    {
        if (!$this->addressBookEntries->contains($addressBookEntry)) {
            $this->addressBookEntries->add($addressBookEntry);
            $addressBookEntry->setOrganisation($this);

            return true;
        }

        return false;
    }

    public function removeAddressBookEntry(AddressBookEntryInterface $addressBookEntry): self
    {
        if ($this->addressBookEntries->contains($addressBookEntry)) {
            $addressBookEntry->setOrganisation(null);
            $this->addressBookEntries->removeElement($addressBookEntry);
        }

        return $this;
    }

    public function getLogo(): ?File
    {
        $branding = $this->getBranding();
        if ($branding instanceof Branding) {
            return $branding->getLogo();
        }

        return null;
    }

    public function setLogo(?FileInterface $logo): self
    {
        $branding = $this->getBranding();
        // If a branding relationship exists, just use it
        if ($branding instanceof Branding) {
            $branding->setLogo($logo);
        }
        // If a branding relationship does not exist, but a file is given,
        // create branding entity and add it as a relationship
        if (!$branding instanceof Branding && $logo instanceof File) {
            $branding = new Branding();
            $branding->setLogo($logo);
            $this->setBranding($branding);
        }

        return $this;
    }

    /**
     * @return Collection<int, Customer>
     */
    public function getCustomers()
    {
        $customers = new ArrayCollection();

        /** @var OrgaStatusInCustomer $statusInCustomer */
        foreach ($this->getStatusInCustomers() as $statusInCustomer) {
            $customer = $statusInCustomer->getCustomer();
            if (!$customers->contains($customer)) {
                $customers->add($customer);
            }
        }

        return $customers;
    }

    public function addCustomerAndOrgaType(
        CustomerInterface $customer,
        OrgaTypeInterface $orgaType,
        string $status = OrgaStatusInCustomer::STATUS_ACCEPTED,
    ): self {
        // create new
        $relation = new OrgaStatusInCustomer();
        $relation->setCustomer($customer);
        $relation->setOrgaType($orgaType);
        $relation->setOrga($this);
        $relation->setStatus($status);
        // showlist is a per-customer decision, so a new orgaType row adopts the value already set
        // for this customer. Without this an orga hidden by an admin would silently become visible
        // again as soon as it gains another orgaType.
        $existingStatuses = $this->getStatusesInCustomer($customer);
        if ([] !== $existingStatuses) {
            $relation->setShowlist($this->getShowlistForCustomer($customer));
        }

        // add to list if not yet exists
        // Collection->contains does not find relation
        $exists = false;
        /** @var OrgaStatusInCustomer $item */
        foreach ($this->getStatusInCustomers() as $item) {
            if (
                $customer === $item->getCustomer()
                && $orgaType === $item->getOrgaType()
                && $this === $item->getOrga()
            ) {
                $exists = true;
            }
        }
        if (!$exists) {
            $relations = $this->getStatusInCustomers();
            $relations->add($relation);
            $this->setStatusInCustomers($relations);
        }

        return $this;
    }

    /**
     * @return Collection<int, OrgaStatusInCustomer>
     */
    public function getStatusInCustomers(): Collection
    {
        return $this->statusInCustomers;
    }

    /**
     * @param Collection<int, OrgaStatusInCustomerInterface> $statusInCustomers
     */
    public function setStatusInCustomers(Collection $statusInCustomers): self
    {
        $this->statusInCustomers = $statusInCustomers;

        return $this;
    }

    public function addStatusInCustomer(OrgaStatusInCustomerInterface $orgaStatusInCustomer): self
    {
        if (!$this->statusInCustomers->contains($orgaStatusInCustomer)) {
            $this->statusInCustomers->add($orgaStatusInCustomer);
        }

        return $this;
    }

    public function addCustomer(CustomerInterface $customer): bool
    {
        if (null === $this->customers) {
            $this->customers = new ArrayCollection();
        }
        if (!$this->customers->contains($customer)) {
            $this->customers[] = $customer;

            return true;
        }

        return false;
    }

    /**
     * @param CustomerInterface[] $customers
     */
    public function addCustomers(array $customers): self
    {
        foreach ($customers as $customer) {
            $this->addCustomer($customer);
        }

        return $this;
    }

    public function removeCustomer(CustomerInterface $customer): self
    {
        $this->customers->removeElement($customer);

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->getId();
    }

    public function isRegisteredInSubdomain($subdomain): bool
    {
        $customers = $this->getCustomers();
        /** @var Customer $customer */
        foreach ($customers as $customer) {
            if ($subdomain === $customer->getSubdomain()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @deprecated this was used to get the customer of a procedure before the
     *             procedure had a customer relationship
     */
    public function getMainCustomer(): ?CustomerInterface
    {
        /** @var OrgaStatusInCustomer $customerOrgaTypes */
        foreach ($this->getStatusInCustomers() as $customerOrgaTypes) {
            $orgaType = $customerOrgaTypes->getOrgaType();
            $orgaTypeName = $orgaType->getName();
            if (OrgaType::MUNICIPALITY === $orgaTypeName && OrgaStatusInCustomer::STATUS_ACCEPTED === $customerOrgaTypes->getStatus()) {
                return $customerOrgaTypes->getCustomer();
            }
        }

        return null;
    }

    /**
     * @return Customer[]
     */
    public function getCustomersByActivationStatus(string $orgaTypeName, string $status): array
    {
        $customers = [];
        /** @var OrgaStatusInCustomer $statusInCustomer */
        foreach ($this->getStatusInCustomers() as $statusInCustomer) {
            $itemStatus = $statusInCustomer->getStatus();
            $itemOrgaTypeName = $statusInCustomer->getOrgaType()->getName();

            if ($itemOrgaTypeName === $orgaTypeName && $itemStatus === $status) {
                $customers[] = $statusInCustomer->getCustomer();
            }
        }

        return $customers;
    }

    public function getMasterUser(string $subdomain): ?User
    {
        $users = $this->getUsers();
        foreach ($users as $user) {
            if (Role::ORGANISATION_ADMINISTRATION === $user->getRoleBySubdomain($subdomain)) {
                return $user;
            }
        }

        return $users->count() > 0
            ? $this->getUsers()->first()
            : null;
    }

    public function getMasterToeb(): ?MasterToeb
    {
        return $this->masterToeb;
    }

    public function setMasterToeb(?MasterToebInterface $masterToeb): self
    {
        $this->masterToeb = $masterToeb;

        return $this;
    }

    public function hasType(string $orgaType, string $currentSubdomain): bool
    {
        return in_array($orgaType, $this->getTypes($currentSubdomain), true);
    }

    public function isDefaultCitizenOrganisation(): bool
    {
        return User::ANONYMOUS_USER_ORGA_ID === $this->id;
    }

    public function getBranding(): ?Branding
    {
        return $this->branding;
    }

    public function setBranding(?BrandingInterface $branding): self
    {
        $this->branding = $branding;

        return $this;
    }

    /**
     * @return Collection<int, InstitutionTag>
     */
    public function getAssignedTags(): Collection
    {
        return $this->assignedTags;
    }

    public function addAssignedTag(InstitutionTagInterface $tag): void
    {
        if (!$this->assignedTags->contains($tag)) {
            $this->assignedTags->add($tag);
            $tag->addTaggedInstitution($this);
        }
    }

    public function removeAssignedTag(InstitutionTagInterface $tag): void
    {
        if ($this->assignedTags->contains($tag)) {
            $this->assignedTags->removeElement($tag);
            $tag->getTaggedInstitutions()->removeElement($this);
        }
    }

    public function getCustomFields(): ?CustomFieldValuesList
    {
        return $this->customFields;
    }

    public function setCustomFields(?CustomFieldValuesList $customFields): void
    {
        $this->customFields = $customFields;
    }

    public function getAiMode(): ?string
    {
        return $this->aiMode;
    }

    public function setAiMode(?string $aiMode): self
    {
        $this->aiMode = $aiMode;

        return $this;
    }
}
