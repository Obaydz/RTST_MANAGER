<?php

namespace App\Repository;

use App\Entity\RestaurantOrder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RestaurantOrder>
 *
 * @method RestaurantOrder|null find($id, $lockMode = null, $lockVersion = null)
 * @method RestaurantOrder|null findOneBy(array $criteria, array $orderBy = null)
 * @method RestaurantOrder[]    findAll()
 * @method RestaurantOrder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RestaurantOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RestaurantOrder::class);
    }
}
