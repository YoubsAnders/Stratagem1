# StratagemAI Distributed Setup Guide

## Overview

Yes, StratagemAI is designed to run in a distributed approach! The system supports horizontal scaling across multiple servers, with components that can be distributed for high availability, load balancing, and improved performance.

## Current Distributed Architecture

### 1. **Microservices Architecture**
- **Laravel Web Application**: Central API and UI
- **Python Crawler System**: Distributed coordinator-worker pattern
- **Database Layer**: PostgreSQL with connection pooling
- **Message Queue**: Redis for Laravel queues, RabbitMQ for crawler coordination
- **Cache Layer**: Redis distributed caching

### 2. **Distributed Components**

#### **Laravel Application (Central Hub)**
- **Role**: API gateway, user interface, data management
- **Scaling**: Horizontal scaling via load balancer
- **Queue Workers**: Multiple specialized workers (AI, high-priority, notifications)
- **Database**: Centralized PostgreSQL with read replicas support

#### **Python Crawler System (Distributed Workers)**
- **Coordinator**: Task distribution and result aggregation
- **Workers**: Scalable crawler instances (3+ replicas)
- **Communication**: RabbitMQ message broker
- **Load Balancing**: Health-based, round-robin, least-loaded strategies

## Distributed Setup Options

### Option 1: Multi-Server Docker Deployment

#### **Architecture**
```
┌─────────────────────────────────────────────────────────────┐
│                    Load Balancer (Nginx/HAProxy)            │
└─────────────────────────────────────────────────────────────┘
                                │
        ┌───────────────────────┼───────────────────────┐
        │                       │                       │
┌───────▼────────┐    ┌────────▼────────┐    ┌────────▼────────┐
│   Web Server 1 │    │   Web Server 2  │    │   Web Server 3  │
│  Laravel App   │    │  Laravel App    │    │  Laravel App    │
│  Queue Workers │    │  Queue Workers  │    │  Queue Workers  │
└────────────────┘    └─────────────────┘    └─────────────────┘
        │                       │                       │
        └───────────────────────┼───────────────────────┘
                                │
┌─────────────────────────────────────────────────────────────┐
│                    Shared Infrastructure                     │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐         │
│  │ PostgreSQL  │  │    Redis    │  │  RabbitMQ   │         │
│  │   Cluster   │  │   Cluster   │  │   Cluster   │         │
│  └─────────────┘  └─────────────┘  └─────────────┘         │
└─────────────────────────────────────────────────────────────┘
                                │
        ┌───────────────────────┼───────────────────────┐
        │                       │                       │
┌───────▼────────┐    ┌────────▼────────┐    ┌────────▼────────┐
│ Crawler Node 1 │    │ Crawler Node 2  │    │ Crawler Node 3  │
│   Coordinator  │    │     Workers     │    │     Workers     │
│     Workers    │    │   (3 replicas)  │    │   (3 replicas)  │
└────────────────┘    └─────────────────┘    └─────────────────┘
```

#### **Implementation**

**1. Infrastructure Setup**
```bash
# Server 1: Web Server + Load Balancer
# Server 2: Web Server
# Server 3: Web Server
# Server 4: Database Cluster (PostgreSQL)
# Server 5: Cache Cluster (Redis)
# Server 6: Message Broker (RabbitMQ)
# Server 7: Crawler Coordinator
# Server 8-10: Crawler Workers
```

**2. Docker Compose for Web Servers**
```yaml
# docker-compose-web.yml
version: '3.8'
services:
  app:
    build: .
    environment:
      - APP_ENV=production
      - DB_HOST=postgres-cluster.internal
      - REDIS_HOST=redis-cluster.internal
      - QUEUE_CONNECTION=redis
    volumes:
      - ./storage:/var/www/html/storage
    networks:
      - web-network

  nginx:
    image: nginx:alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx.conf:/etc/nginx/nginx.conf
    depends_on:
      - app
    networks:
      - web-network

  queue-worker-high:
    build: .
    command: php artisan queue:work --queue=high --tries=3
    environment:
      - DB_HOST=postgres-cluster.internal
      - REDIS_HOST=redis-cluster.internal
    depends_on:
      - app
    networks:
      - web-network

  queue-worker-ai:
    build: .
    command: php artisan queue:work --queue=ai --tries=3
    environment:
      - DB_HOST=postgres-cluster.internal
      - REDIS_HOST=redis-cluster.internal
    depends_on:
      - app
    networks:
      - web-network

networks:
  web-network:
    external: true
```

**3. Docker Compose for Crawler Nodes**
```yaml
# docker-compose-crawler.yml
version: '3.8'
services:
  crawler-coordinator:
    build: ./stratagem-crawler-v3.1
    environment:
      - DISTRIBUTED_MODE=true
      - COORDINATOR_MODE=true
      - LARAVEL_API_BASE_URL=http://web-cluster.internal/api/v1
      - RABBITMQ_HOST=rabbitmq-cluster.internal
      - REDIS_HOST=redis-cluster.internal
    networks:
      - crawler-network

  crawler-worker:
    build: ./stratagem-crawler-v3.1
    environment:
      - DISTRIBUTED_MODE=true
      - WORKER_MODE=true
      - COORDINATOR_HOST=crawler-coordinator.internal
      - RABBITMQ_HOST=rabbitmq-cluster.internal
    deploy:
      replicas: 3
    networks:
      - crawler-network

networks:
  crawler-network:
    external: true
```

### Option 2: Kubernetes Deployment

#### **Architecture**
```
┌─────────────────────────────────────────────────────────────┐
│                    Kubernetes Cluster                       │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐         │
│  │   Ingress   │  │   Service   │  │   Service   │         │
│  │ Controller  │  │   Mesh      │  │ Discovery   │         │
│  └─────────────┘  └─────────────┘  └─────────────┘         │
└─────────────────────────────────────────────────────────────┘
                                │
        ┌───────────────────────┼───────────────────────┐
        │                       │                       │
┌───────▼────────┐    ┌────────▼────────┐    ┌────────▼────────┐
│   Web Pods     │    │  Database Pods  │    │  Crawler Pods   │
│  Laravel App   │    │  PostgreSQL     │    │  Coordinator    │
│  Queue Workers │    │  Redis          │    │  Workers (3x)   │
│  (3 replicas)  │    │  RabbitMQ      │    │  (9 replicas)  │
└────────────────┘    └─────────────────┘    └─────────────────┘
```

#### **Implementation**

**1. Laravel Deployment**
```yaml
# laravel-deployment.yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: stratagemai-web
spec:
  replicas: 3
  selector:
    matchLabels:
      app: stratagemai-web
  template:
    metadata:
      labels:
        app: stratagemai-web
    spec:
      containers:
      - name: laravel-app
        image: stratagemai/laravel:latest
        ports:
        - containerPort: 8000
        env:
        - name: DB_HOST
          value: "postgresql-service"
        - name: REDIS_HOST
          value: "redis-service"
        resources:
          requests:
            memory: "512Mi"
            cpu: "250m"
          limits:
            memory: "1Gi"
            cpu: "500m"
---
apiVersion: v1
kind: Service
metadata:
  name: stratagemai-web-service
spec:
  selector:
    app: stratagemai-web
  ports:
  - port: 80
    targetPort: 8000
  type: ClusterIP
```

**2. Crawler Deployment**
```yaml
# crawler-deployment.yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: stratagemai-crawler-coordinator
spec:
  replicas: 1
  selector:
    matchLabels:
      app: stratagemai-crawler-coordinator
  template:
    metadata:
      labels:
        app: stratagemai-crawler-coordinator
    spec:
      containers:
      - name: crawler-coordinator
        image: stratagemai/crawler:latest
        env:
        - name: COORDINATOR_MODE
          value: "true"
        - name: LARAVEL_API_BASE_URL
          value: "http://stratagemai-web-service/api/v1"
        resources:
          requests:
            memory: "1Gi"
            cpu: "500m"
          limits:
            memory: "2Gi"
            cpu: "1000m"
---
apiVersion: apps/v1
kind: Deployment
metadata:
  name: stratagemai-crawler-workers
spec:
  replicas: 9
  selector:
    matchLabels:
      app: stratagemai-crawler-workers
  template:
    metadata:
      labels:
        app: stratagemai-crawler-workers
    spec:
      containers:
      - name: crawler-worker
        image: stratagemai/crawler:latest
        env:
        - name: WORKER_MODE
          value: "true"
        - name: COORDINATOR_HOST
          value: "stratagemai-crawler-coordinator-service"
        resources:
          requests:
            memory: "512Mi"
            cpu: "250m"
          limits:
            memory: "1Gi"
            cpu: "500m"
```

### Option 3: Hybrid Cloud Deployment

#### **Architecture**
```
┌─────────────────────────────────────────────────────────────┐
│                    Cloud Load Balancer                      │
│                    (AWS ALB/GCP LB)                         │
└─────────────────────────────────────────────────────────────┘
                                │
        ┌───────────────────────┼───────────────────────┐
        │                       │                       │
┌───────▼────────┐    ┌────────▼────────┐    ┌────────▼────────┐
│   AWS Region   │    │   GCP Region    │    │  Azure Region   │
│  Laravel App   │    │  Laravel App    │    │  Laravel App    │
│  Crawler Nodes │    │  Crawler Nodes  │    │  Crawler Nodes  │
└────────────────┘    └─────────────────┘    └─────────────────┘
        │                       │                       │
        └───────────────────────┼───────────────────────┘
                                │
┌─────────────────────────────────────────────────────────────┐
│                    Managed Services                         │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐         │
│  │ AWS RDS     │  │ GCP Cloud   │  │ Azure      │         │
│  │ PostgreSQL  │  │ SQL         │  │ Database   │         │
│  └─────────────┘  └─────────────┘  └─────────────┘         │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐         │
│  │ AWS ElastiCache│ GCP Memory  │  │ Azure      │         │
│  │ Redis       │  │ Store       │  │ Cache      │         │
│  └─────────────┘  └─────────────┘  └─────────────┘         │
└─────────────────────────────────────────────────────────────┘
```

## Distributed Configuration

### 1. **Environment Variables for Distribution**

```bash
# Distributed Mode Configuration
DISTRIBUTED_MODE=true
COORDINATOR_MODE=true
WORKER_MODE=false
NODE_ID=coordinator-main

# Load Balancing Configuration
COORDINATOR_LOAD_BALANCING_ENABLED=true
COORDINATOR_LOAD_BALANCING_STRATEGY=health_based
COORDINATOR_MAX_WORKERS_PER_TASK=3
COORDINATOR_WORKER_HEALTH_CHECK_INTERVAL=30

# Clustering Configuration
COORDINATOR_CLUSTERING_ENABLED=true
COORDINATOR_CLUSTER_ID=production-cluster-1
COORDINATOR_PRIMARY=true
COORDINATOR_ELECTION_TIMEOUT=30000
COORDINATOR_HEARTBEAT_INTERVAL=10
COORDINATOR_FAILOVER_TIMEOUT=60

# Worker Configuration
COORDINATOR_WORKER_HEALTH_THRESHOLD=0.5
COORDINATOR_MIN_HEALTH_SCORE=0.6
COORDINATOR_LOAD_THRESHOLD=0.8

# Communication Configuration
RABBITMQ_HOST=rabbitmq-cluster.internal
RABBITMQ_PORT=5672
RABBITMQ_USER=guest
RABBITMQ_PASS=guest

# API Configuration
LARAVEL_API_BASE_URL=http://web-cluster.internal/api/v1
REDIS_HOST=redis-cluster.internal
REDIS_PORT=6379
```

### 2. **Load Balancing Strategies**

#### **Health-Based Load Balancing**
```python
# Prioritizes workers with best health scores
def select_worker_health_based(self, available_workers):
    healthy_workers = [w for w in available_workers if w.health_score >= self.min_health_score]
    if healthy_workers:
        return max(healthy_workers, key=lambda w: w.health_score)
    return None
```

#### **Least-Loaded Strategy**
```python
# Selects worker with lowest current load
def select_worker_least_loaded(self, available_workers):
    return min(available_workers, key=lambda w: w.current_load)
```

#### **Round-Robin Strategy**
```python
# Distributes tasks evenly across workers
def select_worker_round_robin(self, available_workers):
    self.round_robin_index = (self.round_robin_index + 1) % len(available_workers)
    return available_workers[self.round_robin_index]
```

### 3. **Service Discovery**

#### **Consul Integration**
```yaml
# consul-config.yaml
services:
  - name: stratagemai-web
    port: 80
    check:
      http: http://localhost/health
      interval: 10s
  - name: stratagemai-crawler-coordinator
    port: 8082
    check:
      http: http://localhost:8082/health
      interval: 10s
  - name: stratagemai-crawler-worker
    port: 8083
    check:
      http: http://localhost:8083/health
      interval: 10s
```

#### **Kubernetes Service Discovery**
```yaml
# service-discovery.yaml
apiVersion: v1
kind: Service
metadata:
  name: stratagemai-web-service
  labels:
    app: stratagemai-web
spec:
  selector:
    app: stratagemai-web
  ports:
  - port: 80
    targetPort: 8000
  type: ClusterIP
---
apiVersion: v1
kind: Service
metadata:
  name: stratagemai-crawler-coordinator-service
  labels:
    app: stratagemai-crawler-coordinator
spec:
  selector:
    app: stratagemai-crawler-coordinator
  ports:
  - port: 8082
    targetPort: 8082
  type: ClusterIP
```

## Scaling Strategies

### 1. **Horizontal Scaling**

#### **Web Application Scaling**
```bash
# Docker Compose scaling
docker-compose up -d --scale queue-worker-high=5
docker-compose up -d --scale queue-worker-ai=3
docker-compose up -d --scale queue-worker-default=10

# Kubernetes scaling
kubectl scale deployment stratagemai-web --replicas=5
kubectl scale deployment stratagemai-crawler-workers --replicas=15
```

#### **Crawler Worker Scaling**
```bash
# Scale crawler workers based on load
kubectl autoscale deployment stratagemai-crawler-workers --min=3 --max=20 --cpu-percent=70
```

### 2. **Vertical Scaling**

#### **Resource Optimization**
```yaml
# resource-limits.yaml
resources:
  requests:
    memory: "1Gi"
    cpu: "500m"
  limits:
    memory: "4Gi"
    cpu: "2000m"
```

### 3. **Auto-Scaling Configuration**

#### **Kubernetes HPA**
```yaml
# hpa.yaml
apiVersion: autoscaling/v2
kind: HorizontalPodAutoscaler
metadata:
  name: stratagemai-web-hpa
spec:
  scaleTargetRef:
    apiVersion: apps/v1
    kind: Deployment
    name: stratagemai-web
  minReplicas: 3
  maxReplicas: 10
  metrics:
  - type: Resource
    resource:
      name: cpu
      target:
        type: Utilization
        averageUtilization: 70
  - type: Resource
    resource:
      name: memory
      target:
        type: Utilization
        averageUtilization: 80
```

## Monitoring and Observability

### 1. **Distributed Tracing**

#### **Jaeger Integration**
```yaml
# jaeger-config.yaml
apiVersion: v1
kind: ConfigMap
metadata:
  name: jaeger-config
data:
  JAEGER_AGENT_HOST: jaeger-agent
  JAEGER_AGENT_PORT: "6831"
  JAEGER_SAMPLER_TYPE: "const"
  JAEGER_SAMPLER_PARAM: "1"
```

### 2. **Metrics Collection**

#### **Prometheus Configuration**
```yaml
# prometheus-config.yaml
global:
  scrape_interval: 15s
scrape_configs:
- job_name: 'stratagemai-web'
  static_configs:
  - targets: ['stratagemai-web-service:80']
- job_name: 'stratagemai-crawler'
  static_configs:
  - targets: ['stratagemai-crawler-coordinator-service:8082']
```

### 3. **Log Aggregation**

#### **ELK Stack Integration**
```yaml
# elasticsearch-config.yaml
apiVersion: v1
kind: ConfigMap
metadata:
  name: elasticsearch-config
data:
  elasticsearch.yml: |
    cluster.name: stratagemai-cluster
    node.name: stratagemai-node
    network.host: 0.0.0.0
    discovery.seed_hosts: ["elasticsearch-service"]
```

## High Availability

### 1. **Database High Availability**

#### **PostgreSQL Cluster**
```yaml
# postgresql-cluster.yaml
apiVersion: postgresql.cnpg.io/v1
kind: Cluster
metadata:
  name: stratagemai-postgresql
spec:
  instances: 3
  postgresql:
    parameters:
      max_connections: "200"
      shared_preload_libraries: "pg_stat_statements"
  bootstrap:
    initdb:
      database: stratagemai
      owner: stratagemai
      secret:
        name: stratagemai-postgresql-credentials
  storage:
    size: 100Gi
    storageClass: fast-ssd
```

### 2. **Cache High Availability**

#### **Redis Cluster**
```yaml
# redis-cluster.yaml
apiVersion: redis.redis.opstreelabs.in/v1beta1
kind: RedisCluster
metadata:
  name: stratagemai-redis
spec:
  clusterSize: 6
  clusterVersion: v7
  persistenceEnabled: true
  storage:
    volumeClaimTemplate:
      spec:
        accessModes: ["ReadWriteOnce"]
        resources:
          requests:
            storage: 10Gi
```

### 3. **Message Queue High Availability**

#### **RabbitMQ Cluster**
```yaml
# rabbitmq-cluster.yaml
apiVersion: rabbitmq.com/v1beta1
kind: RabbitmqCluster
metadata:
  name: stratagemai-rabbitmq
spec:
  replicas: 3
  persistence:
    storageClassName: fast-ssd
    storage: 10Gi
  resources:
    requests:
      cpu: 500m
      memory: 1Gi
    limits:
      cpu: 1000m
      memory: 2Gi
```

## Deployment Scripts

### 1. **Multi-Server Deployment Script**

```bash
#!/bin/bash
# deploy-distributed.sh

# Configuration
WEB_SERVERS=("web1.example.com" "web2.example.com" "web3.example.com")
CRAWLER_SERVERS=("crawler1.example.com" "crawler2.example.com" "crawler3.example.com")
DB_SERVER="db.example.com"
CACHE_SERVER="cache.example.com"
MQ_SERVER="mq.example.com"

# Deploy web servers
for server in "${WEB_SERVERS[@]}"; do
    echo "Deploying to web server: $server"
    scp docker-compose-web.yml $server:/opt/stratagemai/
    ssh $server "cd /opt/stratagemai && docker-compose -f docker-compose-web.yml up -d"
done

# Deploy crawler servers
for server in "${CRAWLER_SERVERS[@]}"; do
    echo "Deploying to crawler server: $server"
    scp docker-compose-crawler.yml $server:/opt/stratagemai/
    ssh $server "cd /opt/stratagemai && docker-compose -f docker-compose-crawler.yml up -d"
done

# Deploy infrastructure
echo "Deploying database server: $DB_SERVER"
scp docker-compose-db.yml $DB_SERVER:/opt/stratagemai/
ssh $DB_SERVER "cd /opt/stratagemai && docker-compose -f docker-compose-db.yml up -d"

echo "Deploying cache server: $CACHE_SERVER"
scp docker-compose-cache.yml $CACHE_SERVER:/opt/stratagemai/
ssh $CACHE_SERVER "cd /opt/stratagemai && docker-compose -f docker-compose-cache.yml up -d"

echo "Deploying message queue server: $MQ_SERVER"
scp docker-compose-mq.yml $MQ_SERVER:/opt/stratagemai/
ssh $MQ_SERVER "cd /opt/stratagemai && docker-compose -f docker-compose-mq.yml up -d"

echo "Distributed deployment completed!"
```

### 2. **Kubernetes Deployment Script**

```bash
#!/bin/bash
# deploy-k8s.sh

# Apply configurations
kubectl apply -f namespace.yaml
kubectl apply -f configmap.yaml
kubectl apply -f secrets.yaml
kubectl apply -f postgresql-cluster.yaml
kubectl apply -f redis-cluster.yaml
kubectl apply -f rabbitmq-cluster.yaml
kubectl apply -f laravel-deployment.yaml
kubectl apply -f crawler-deployment.yaml
kubectl apply -f service.yaml
kubectl apply -f ingress.yaml
kubectl apply -f hpa.yaml

# Wait for deployments
kubectl wait --for=condition=available --timeout=300s deployment/stratagemai-web
kubectl wait --for=condition=available --timeout=300s deployment/stratagemai-crawler-coordinator
kubectl wait --for=condition=available --timeout=300s deployment/stratagemai-crawler-workers

echo "Kubernetes deployment completed!"
```

## Performance Optimization

### 1. **Database Optimization**

#### **Connection Pooling**
```yaml
# database-config.yaml
database:
  connections:
    default:
      driver: pgsql
      host: postgresql-cluster
      port: 5432
      database: stratagemai
      username: stratagemai
      password: ${DB_PASSWORD}
      pool:
        min: 5
        max: 50
        acquire_timeout: 30
        idle_timeout: 300
```

### 2. **Cache Optimization**

#### **Redis Configuration**
```yaml
# redis-config.yaml
redis:
  cluster:
    enabled: true
    nodes:
      - redis-node-1:6379
      - redis-node-2:6379
      - redis-node-3:6379
  options:
    maxmemory: 2gb
    maxmemory-policy: allkeys-lru
    tcp-keepalive: 60
```

### 3. **Load Balancing**

#### **Nginx Configuration**
```nginx
# nginx.conf
upstream stratagemai_backend {
    least_conn;
    server web1.internal:80 max_fails=3 fail_timeout=30s;
    server web2.internal:80 max_fails=3 fail_timeout=30s;
    server web3.internal:80 max_fails=3 fail_timeout=30s;
}

server {
    listen 80;
    server_name stratagemai.com;
    
    location / {
        proxy_pass http://stratagemai_backend;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

## Conclusion

StratagemAI is fully capable of running in a distributed approach with:

✅ **Horizontal Scaling**: Multiple web servers and crawler workers
✅ **Load Balancing**: Health-based, round-robin, and least-loaded strategies
✅ **High Availability**: Database clusters, Redis clusters, RabbitMQ clusters
✅ **Service Discovery**: Consul, Kubernetes, or custom solutions
✅ **Auto-Scaling**: Kubernetes HPA, Docker Swarm, or custom scaling
✅ **Monitoring**: Distributed tracing, metrics collection, log aggregation
✅ **Multi-Cloud**: Support for AWS, GCP, Azure deployments

The system is designed with microservices architecture principles and can scale from a single server to hundreds of nodes across multiple data centers.
