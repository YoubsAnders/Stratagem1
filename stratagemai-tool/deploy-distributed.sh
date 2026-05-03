#!/bin/bash

# StratagemAI Distributed Deployment Script
# This script deploys StratagemAI in a distributed architecture across multiple servers
# Author: StratagemAI Team
# Version: 1.0
# Date: September 2025

set -e  # Exit on any error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration variables
DEPLOYMENT_TYPE=""  # docker, kubernetes, hybrid
WEB_SERVERS=()
CRAWLER_SERVERS=()
DB_SERVER=""
CACHE_SERVER=""
MQ_SERVER=""
LOAD_BALANCER_SERVER=""
NAMESPACE="stratagemai"
DOMAIN_NAME=""
ADMIN_EMAIL=""
ADMIN_PASSWORD=""
DB_PASSWORD=""

# Function to print colored output
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Function to get user input
get_deployment_config() {
    echo -e "${BLUE}=== StratagemAI Distributed Deployment Configuration ===${NC}"
    echo
    
    # Deployment type
    while [[ -z "$DEPLOYMENT_TYPE" ]]; do
        echo "Select deployment type:"
        echo "1) Docker Compose (Multi-server)"
        echo "2) Kubernetes"
        echo "3) Hybrid Cloud"
        read -p "Enter choice (1-3): " choice
        
        case $choice in
            1) DEPLOYMENT_TYPE="docker" ;;
            2) DEPLOYMENT_TYPE="kubernetes" ;;
            3) DEPLOYMENT_TYPE="hybrid" ;;
            *) print_warning "Invalid choice. Please select 1, 2, or 3." ;;
        esac
    done
    
    # Domain name
    while [[ -z "$DOMAIN_NAME" ]]; do
        read -p "Enter your domain name (e.g., stratagemai.yourdomain.com): " DOMAIN_NAME
        if [[ -z "$DOMAIN_NAME" ]]; then
            print_warning "Domain name cannot be empty"
        fi
    done
    
    # Admin credentials
    while [[ -z "$ADMIN_EMAIL" ]]; do
        read -p "Enter admin email address: " ADMIN_EMAIL
        if [[ -z "$ADMIN_EMAIL" ]]; then
            print_warning "Admin email cannot be empty"
        fi
    done
    
    while [[ -z "$ADMIN_PASSWORD" ]]; do
        read -s -p "Enter admin password: " ADMIN_PASSWORD
        echo
        if [[ -z "$ADMIN_PASSWORD" ]]; then
            print_warning "Admin password cannot be empty"
        fi
    done
    
    # Database password
    while [[ -z "$DB_PASSWORD" ]]; do
        read -s -p "Enter database password: " DB_PASSWORD
        echo
        if [[ -z "$DB_PASSWORD" ]]; then
            print_warning "Database password cannot be empty"
        fi
    done
    
    # Server configuration based on deployment type
    case $DEPLOYMENT_TYPE in
        "docker")
            get_docker_config
            ;;
        "kubernetes")
            get_kubernetes_config
            ;;
        "hybrid")
            get_hybrid_config
            ;;
    esac
    
    echo
    print_status "Configuration completed. Proceeding with deployment..."
    echo
}

# Function to get Docker configuration
get_docker_config() {
    print_status "Docker Compose Multi-Server Configuration"
    
    # Web servers
    echo "Enter web server addresses (press Enter when done):"
    while true; do
        read -p "Web server address (or press Enter to finish): " server
        if [[ -z "$server" ]]; then
            break
        fi
        WEB_SERVERS+=("$server")
    done
    
    if [[ ${#WEB_SERVERS[@]} -eq 0 ]]; then
        print_error "At least one web server is required"
        exit 1
    fi
    
    # Crawler servers
    echo "Enter crawler server addresses (press Enter when done):"
    while true; do
        read -p "Crawler server address (or press Enter to finish): " server
        if [[ -z "$server" ]]; then
            break
        fi
        CRAWLER_SERVERS+=("$server")
    done
    
    if [[ ${#CRAWLER_SERVERS[@]} -eq 0 ]]; then
        print_error "At least one crawler server is required"
        exit 1
    fi
    
    # Infrastructure servers
    read -p "Database server address: " DB_SERVER
    read -p "Cache server address: " CACHE_SERVER
    read -p "Message queue server address: " MQ_SERVER
    read -p "Load balancer server address: " LOAD_BALANCER_SERVER
}

# Function to get Kubernetes configuration
get_kubernetes_config() {
    print_status "Kubernetes Configuration"
    
    read -p "Kubernetes namespace (default: stratagemai): " NAMESPACE
    NAMESPACE=${NAMESPACE:-stratagemai}
    
    read -p "Kubernetes context: " KUBE_CONTEXT
    
    if [[ -n "$KUBE_CONTEXT" ]]; then
        kubectl config use-context "$KUBE_CONTEXT"
    fi
}

# Function to get hybrid configuration
get_hybrid_config() {
    print_status "Hybrid Cloud Configuration"
    
    echo "Enter cloud provider information:"
    read -p "Primary cloud provider (aws/gcp/azure): " PRIMARY_CLOUD
    read -p "Secondary cloud provider (aws/gcp/azure): " SECONDARY_CLOUD
    
    echo "Enter region information:"
    read -p "Primary region: " PRIMARY_REGION
    read -p "Secondary region: " SECONDARY_REGION
}

# Function to create Docker Compose files
create_docker_compose_files() {
    print_status "Creating Docker Compose files..."
    
    # Web server compose file
    cat > docker-compose-web.yml << 'EOF'
version: '3.8'
services:
  app:
    build: .
    environment:
      - APP_ENV=production
      - APP_URL=https://${DOMAIN_NAME}
      - DB_HOST=${DB_SERVER}
      - DB_PASSWORD=${DB_PASSWORD}
      - REDIS_HOST=${CACHE_SERVER}
      - QUEUE_CONNECTION=redis
      - ADMIN_EMAIL=${ADMIN_EMAIL}
      - ADMIN_PASSWORD=${ADMIN_PASSWORD}
    volumes:
      - ./storage:/var/www/html/storage
    networks:
      - stratagemai-network

  nginx:
    image: nginx:alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx.conf:/etc/nginx/nginx.conf
      - ./ssl:/etc/ssl
    depends_on:
      - app
    networks:
      - stratagemai-network

  queue-worker-high:
    build: .
    command: php artisan queue:work --queue=high --tries=3
    environment:
      - DB_HOST=${DB_SERVER}
      - REDIS_HOST=${CACHE_SERVER}
    depends_on:
      - app
    networks:
      - stratagemai-network

  queue-worker-ai:
    build: .
    command: php artisan queue:work --queue=ai --tries=3
    environment:
      - DB_HOST=${DB_SERVER}
      - REDIS_HOST=${CACHE_SERVER}
    depends_on:
      - app
    networks:
      - stratagemai-network

  queue-worker-default:
    build: .
    command: php artisan queue:work --queue=default --tries=3
    environment:
      - DB_HOST=${DB_SERVER}
      - REDIS_HOST=${CACHE_SERVER}
    depends_on:
      - app
    networks:
      - stratagemai-network

networks:
  stratagemai-network:
    external: true
EOF

    # Crawler compose file
    cat > docker-compose-crawler.yml << 'EOF'
version: '3.8'
services:
  crawler-coordinator:
    build: ./stratagem-crawler-v3.1
    environment:
      - DISTRIBUTED_MODE=true
      - COORDINATOR_MODE=true
      - WORKER_MODE=false
      - NODE_ID=coordinator-main
      - LARAVEL_API_BASE_URL=http://${LOAD_BALANCER_SERVER}/api/v1
      - RABBITMQ_HOST=${MQ_SERVER}
      - REDIS_HOST=${CACHE_SERVER}
      - COORDINATOR_LOAD_BALANCING_ENABLED=true
      - COORDINATOR_LOAD_BALANCING_STRATEGY=health_based
      - COORDINATOR_MAX_WORKERS_PER_TASK=3
    networks:
      - stratagemai-network

  crawler-worker:
    build: ./stratagem-crawler-v3.1
    environment:
      - DISTRIBUTED_MODE=true
      - WORKER_MODE=true
      - COORDINATOR_MODE=false
      - COORDINATOR_HOST=crawler-coordinator
      - RABBITMQ_HOST=${MQ_SERVER}
      - REDIS_HOST=${CACHE_SERVER}
    deploy:
      replicas: 3
    networks:
      - stratagemai-network

networks:
  stratagemai-network:
    external: true
EOF

    # Database compose file
    cat > docker-compose-db.yml << 'EOF'
version: '3.8'
services:
  postgresql:
    image: postgres:15
    environment:
      - POSTGRES_DB=stratagemai
      - POSTGRES_USER=stratagemai
      - POSTGRES_PASSWORD=${DB_PASSWORD}
    volumes:
      - postgres_data:/var/lib/postgresql/data
      - ./init.sql:/docker-entrypoint-initdb.d/init.sql
    ports:
      - "5432:5432"
    networks:
      - stratagemai-network

volumes:
  postgres_data:

networks:
  stratagemai-network:
    external: true
EOF

    # Cache compose file
    cat > docker-compose-cache.yml << 'EOF'
version: '3.8'
services:
  redis:
    image: redis:7-alpine
    command: redis-server --appendonly yes --maxmemory 2gb --maxmemory-policy allkeys-lru
    volumes:
      - redis_data:/data
    ports:
      - "6379:6379"
    networks:
      - stratagemai-network

volumes:
  redis_data:

networks:
  stratagemai-network:
    external: true
EOF

    # Message queue compose file
    cat > docker-compose-mq.yml << 'EOF'
version: '3.8'
services:
  rabbitmq:
    image: rabbitmq:3-management
    environment:
      - RABBITMQ_DEFAULT_USER=guest
      - RABBITMQ_DEFAULT_PASS=guest
    volumes:
      - rabbitmq_data:/var/lib/rabbitmq
    ports:
      - "5672:5672"
      - "15672:15672"
    networks:
      - stratagemai-network

volumes:
  rabbitmq_data:

networks:
  stratagemai-network:
    external: true
EOF

    # Load balancer compose file
    cat > docker-compose-lb.yml << 'EOF'
version: '3.8'
services:
  nginx-lb:
    image: nginx:alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx-lb.conf:/etc/nginx/nginx.conf
      - ./ssl:/etc/ssl
    networks:
      - stratagemai-network

networks:
  stratagemai-network:
    external: true
EOF

    print_success "Docker Compose files created"
}

# Function to create Kubernetes manifests
create_kubernetes_manifests() {
    print_status "Creating Kubernetes manifests..."
    
    # Namespace
    cat > namespace.yaml << EOF
apiVersion: v1
kind: Namespace
metadata:
  name: ${NAMESPACE}
EOF

    # ConfigMap
    cat > configmap.yaml << EOF
apiVersion: v1
kind: ConfigMap
metadata:
  name: stratagemai-config
  namespace: ${NAMESPACE}
data:
  APP_ENV: "production"
  APP_URL: "https://${DOMAIN_NAME}"
  DB_HOST: "postgresql-service"
  REDIS_HOST: "redis-service"
  RABBITMQ_HOST: "rabbitmq-service"
  DISTRIBUTED_MODE: "true"
  COORDINATOR_LOAD_BALANCING_ENABLED: "true"
  COORDINATOR_LOAD_BALANCING_STRATEGY: "health_based"
EOF

    # Secrets
    cat > secrets.yaml << EOF
apiVersion: v1
kind: Secret
metadata:
  name: stratagemai-secrets
  namespace: ${NAMESPACE}
type: Opaque
data:
  DB_PASSWORD: $(echo -n "${DB_PASSWORD}" | base64)
  ADMIN_EMAIL: $(echo -n "${ADMIN_EMAIL}" | base64)
  ADMIN_PASSWORD: $(echo -n "${ADMIN_PASSWORD}" | base64)
EOF

    # PostgreSQL
    cat > postgresql.yaml << EOF
apiVersion: postgresql.cnpg.io/v1
kind: Cluster
metadata:
  name: stratagemai-postgresql
  namespace: ${NAMESPACE}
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
---
apiVersion: v1
kind: Service
metadata:
  name: postgresql-service
  namespace: ${NAMESPACE}
spec:
  selector:
    postgresql.cnpg.io/cluster: stratagemai-postgresql
  ports:
  - port: 5432
    targetPort: 5432
  type: ClusterIP
EOF

    # Redis
    cat > redis.yaml << EOF
apiVersion: redis.redis.opstreelabs.in/v1beta1
kind: RedisCluster
metadata:
  name: stratagemai-redis
  namespace: ${NAMESPACE}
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
---
apiVersion: v1
kind: Service
metadata:
  name: redis-service
  namespace: ${NAMESPACE}
spec:
  selector:
    redis.redis.opstreelabs.in/cluster: stratagemai-redis
  ports:
  - port: 6379
    targetPort: 6379
  type: ClusterIP
EOF

    # RabbitMQ
    cat > rabbitmq.yaml << EOF
apiVersion: rabbitmq.com/v1beta1
kind: RabbitmqCluster
metadata:
  name: stratagemai-rabbitmq
  namespace: ${NAMESPACE}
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
---
apiVersion: v1
kind: Service
metadata:
  name: rabbitmq-service
  namespace: ${NAMESPACE}
spec:
  selector:
    app.kubernetes.io/name: rabbitmq
    app.kubernetes.io/instance: stratagemai-rabbitmq
  ports:
  - port: 5672
    targetPort: 5672
  - port: 15672
    targetPort: 15672
  type: ClusterIP
EOF

    # Laravel Deployment
    cat > laravel-deployment.yaml << EOF
apiVersion: apps/v1
kind: Deployment
metadata:
  name: stratagemai-web
  namespace: ${NAMESPACE}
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
        envFrom:
        - configMapRef:
            name: stratagemai-config
        - secretRef:
            name: stratagemai-secrets
        resources:
          requests:
            memory: "512Mi"
            cpu: "250m"
          limits:
            memory: "1Gi"
            cpu: "500m"
        livenessProbe:
          httpGet:
            path: /health
            port: 8000
          initialDelaySeconds: 30
          periodSeconds: 10
        readinessProbe:
          httpGet:
            path: /health
            port: 8000
          initialDelaySeconds: 5
          periodSeconds: 5
---
apiVersion: v1
kind: Service
metadata:
  name: stratagemai-web-service
  namespace: ${NAMESPACE}
spec:
  selector:
    app: stratagemai-web
  ports:
  - port: 80
    targetPort: 8000
  type: ClusterIP
EOF

    # Crawler Deployment
    cat > crawler-deployment.yaml << EOF
apiVersion: apps/v1
kind: Deployment
metadata:
  name: stratagemai-crawler-coordinator
  namespace: ${NAMESPACE}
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
        envFrom:
        - configMapRef:
            name: stratagemai-config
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
  namespace: ${NAMESPACE}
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
        envFrom:
        - configMapRef:
            name: stratagemai-config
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
  name: stratagemai-crawler-coordinator-service
  namespace: ${NAMESPACE}
spec:
  selector:
    app: stratagemai-crawler-coordinator
  ports:
  - port: 8082
    targetPort: 8082
  type: ClusterIP
EOF

    # Ingress
    cat > ingress.yaml << EOF
apiVersion: networking.k8s.io/v1
kind: Ingress
metadata:
  name: stratagemai-ingress
  namespace: ${NAMESPACE}
  annotations:
    nginx.ingress.kubernetes.io/rewrite-target: /
    nginx.ingress.kubernetes.io/ssl-redirect: "true"
    cert-manager.io/cluster-issuer: "letsencrypt-prod"
spec:
  tls:
  - hosts:
    - ${DOMAIN_NAME}
    secretName: stratagemai-tls
  rules:
  - host: ${DOMAIN_NAME}
    http:
      paths:
      - path: /
        pathType: Prefix
        backend:
          service:
            name: stratagemai-web-service
            port:
              number: 80
EOF

    # HPA
    cat > hpa.yaml << EOF
apiVersion: autoscaling/v2
kind: HorizontalPodAutoscaler
metadata:
  name: stratagemai-web-hpa
  namespace: ${NAMESPACE}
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
---
apiVersion: autoscaling/v2
kind: HorizontalPodAutoscaler
metadata:
  name: stratagemai-crawler-workers-hpa
  namespace: ${NAMESPACE}
spec:
  scaleTargetRef:
    apiVersion: apps/v1
    kind: Deployment
    name: stratagemai-crawler-workers
  minReplicas: 3
  maxReplicas: 20
  metrics:
  - type: Resource
    resource:
      name: cpu
      target:
        type: Utilization
        averageUtilization: 70
EOF

    print_success "Kubernetes manifests created"
}

# Function to deploy Docker services
deploy_docker_services() {
    print_status "Deploying Docker services..."
    
    # Create network
    docker network create stratagemai-network 2>/dev/null || true
    
    # Deploy infrastructure first
    print_status "Deploying database server: $DB_SERVER"
    scp docker-compose-db.yml $DB_SERVER:/opt/stratagemai/
    ssh $DB_SERVER "cd /opt/stratagemai && DOMAIN_NAME=$DOMAIN_NAME DB_PASSWORD=$DB_PASSWORD docker-compose -f docker-compose-db.yml up -d"
    
    print_status "Deploying cache server: $CACHE_SERVER"
    scp docker-compose-cache.yml $CACHE_SERVER:/opt/stratagemai/
    ssh $CACHE_SERVER "cd /opt/stratagemai && docker-compose -f docker-compose-cache.yml up -d"
    
    print_status "Deploying message queue server: $MQ_SERVER"
    scp docker-compose-mq.yml $MQ_SERVER:/opt/stratagemai/
    ssh $MQ_SERVER "cd /opt/stratagemai && docker-compose -f docker-compose-mq.yml up -d"
    
    # Wait for infrastructure to be ready
    sleep 30
    
    # Deploy web servers
    for server in "${WEB_SERVERS[@]}"; do
        print_status "Deploying web server: $server"
        scp docker-compose-web.yml $server:/opt/stratagemai/
        ssh $server "cd /opt/stratagemai && DOMAIN_NAME=$DOMAIN_NAME DB_SERVER=$DB_SERVER CACHE_SERVER=$CACHE_SERVER ADMIN_EMAIL=$ADMIN_EMAIL ADMIN_PASSWORD=$ADMIN_PASSWORD DB_PASSWORD=$DB_PASSWORD docker-compose -f docker-compose-web.yml up -d"
    done
    
    # Deploy crawler servers
    for server in "${CRAWLER_SERVERS[@]}"; do
        print_status "Deploying crawler server: $server"
        scp docker-compose-crawler.yml $server:/opt/stratagemai/
        ssh $server "cd /opt/stratagemai && LOAD_BALANCER_SERVER=$LOAD_BALANCER_SERVER MQ_SERVER=$MQ_SERVER CACHE_SERVER=$CACHE_SERVER docker-compose -f docker-compose-crawler.yml up -d"
    done
    
    # Deploy load balancer
    print_status "Deploying load balancer: $LOAD_BALANCER_SERVER"
    scp docker-compose-lb.yml $LOAD_BALANCER_SERVER:/opt/stratagemai/
    ssh $LOAD_BALANCER_SERVER "cd /opt/stratagemai && docker-compose -f docker-compose-lb.yml up -d"
    
    print_success "Docker services deployed"
}

# Function to deploy Kubernetes services
deploy_kubernetes_services() {
    print_status "Deploying Kubernetes services..."
    
    # Apply configurations
    kubectl apply -f namespace.yaml
    kubectl apply -f configmap.yaml
    kubectl apply -f secrets.yaml
    kubectl apply -f postgresql.yaml
    kubectl apply -f redis.yaml
    kubectl apply -f rabbitmq.yaml
    kubectl apply -f laravel-deployment.yaml
    kubectl apply -f crawler-deployment.yaml
    kubectl apply -f ingress.yaml
    kubectl apply -f hpa.yaml
    
    # Wait for deployments
    print_status "Waiting for deployments to be ready..."
    kubectl wait --for=condition=available --timeout=300s deployment/stratagemai-web -n $NAMESPACE
    kubectl wait --for=condition=available --timeout=300s deployment/stratagemai-crawler-coordinator -n $NAMESPACE
    kubectl wait --for=condition=available --timeout=300s deployment/stratagemai-crawler-workers -n $NAMESPACE
    
    print_success "Kubernetes services deployed"
}

# Function to deploy hybrid cloud services
deploy_hybrid_services() {
    print_status "Deploying hybrid cloud services..."
    
    # This would integrate with cloud provider APIs
    # For now, we'll create a template for cloud deployment
    
    cat > cloud-deployment-template.yaml << EOF
# Cloud deployment template
# This template would be customized for each cloud provider

# AWS EKS
# GCP GKE  
# Azure AKS

# Multi-region deployment configuration
regions:
  primary: ${PRIMARY_REGION}
  secondary: ${SECONDARY_REGION}

cloud_providers:
  primary: ${PRIMARY_CLOUD}
  secondary: ${SECONDARY_CLOUD}

services:
  web:
    replicas: 3
    regions: [primary, secondary]
  crawler:
    replicas: 9
    regions: [primary, secondary]
  database:
    replicas: 3
    regions: [primary]
  cache:
    replicas: 6
    regions: [primary, secondary]
EOF
    
    print_success "Hybrid cloud deployment template created"
    print_warning "Manual configuration required for cloud provider integration"
}

# Function to verify deployment
verify_deployment() {
    print_status "Verifying deployment..."
    
    case $DEPLOYMENT_TYPE in
        "docker")
            verify_docker_deployment
            ;;
        "kubernetes")
            verify_kubernetes_deployment
            ;;
        "hybrid")
            verify_hybrid_deployment
            ;;
    esac
}

# Function to verify Docker deployment
verify_docker_deployment() {
    print_status "Verifying Docker deployment..."
    
    # Check load balancer
    if curl -s http://$LOAD_BALANCER_SERVER/health > /dev/null; then
        print_success "Load balancer is responding"
    else
        print_warning "Load balancer may not be responding correctly"
    fi
    
    # Check web servers
    for server in "${WEB_SERVERS[@]}"; do
        if ssh $server "docker ps | grep stratagemai-web" > /dev/null; then
            print_success "Web server $server is running"
        else
            print_warning "Web server $server may not be running"
        fi
    done
    
    # Check crawler servers
    for server in "${CRAWLER_SERVERS[@]}"; do
        if ssh $server "docker ps | grep stratagemai-crawler" > /dev/null; then
            print_success "Crawler server $server is running"
        else
            print_warning "Crawler server $server may not be running"
        fi
    done
}

# Function to verify Kubernetes deployment
verify_kubernetes_deployment() {
    print_status "Verifying Kubernetes deployment..."
    
    # Check pods
    kubectl get pods -n $NAMESPACE
    
    # Check services
    kubectl get services -n $NAMESPACE
    
    # Check ingress
    kubectl get ingress -n $NAMESPACE
    
    # Check HPA
    kubectl get hpa -n $NAMESPACE
}

# Function to verify hybrid deployment
verify_hybrid_deployment() {
    print_status "Verifying hybrid deployment..."
    print_warning "Manual verification required for cloud provider integration"
}

# Function to display deployment summary
display_deployment_summary() {
    echo
    echo -e "${GREEN}=== StratagemAI Distributed Deployment Complete ===${NC}"
    echo
    echo -e "${BLUE}Deployment Summary:${NC}"
    echo "  • Deployment Type: $DEPLOYMENT_TYPE"
    echo "  • Domain: https://$DOMAIN_NAME"
    echo "  • Admin Email: $ADMIN_EMAIL"
    echo "  • Namespace: $NAMESPACE"
    echo
    
    case $DEPLOYMENT_TYPE in
        "docker")
            echo -e "${BLUE}Docker Deployment:${NC}"
            echo "  • Web Servers: ${#WEB_SERVERS[@]} servers"
            echo "  • Crawler Servers: ${#CRAWLER_SERVERS[@]} servers"
            echo "  • Load Balancer: $LOAD_BALANCER_SERVER"
            echo "  • Database: $DB_SERVER"
            echo "  • Cache: $CACHE_SERVER"
            echo "  • Message Queue: $MQ_SERVER"
            ;;
        "kubernetes")
            echo -e "${BLUE}Kubernetes Deployment:${NC}"
            echo "  • Namespace: $NAMESPACE"
            echo "  • Web Replicas: 3"
            echo "  • Crawler Workers: 9"
            echo "  • Auto-scaling: Enabled"
            ;;
        "hybrid")
            echo -e "${BLUE}Hybrid Cloud Deployment:${NC}"
            echo "  • Primary Cloud: $PRIMARY_CLOUD"
            echo "  • Secondary Cloud: $SECONDARY_CLOUD"
            echo "  • Primary Region: $PRIMARY_REGION"
            echo "  • Secondary Region: $SECONDARY_REGION"
            ;;
    esac
    
    echo
    echo -e "${BLUE}Management Commands:${NC}"
    case $DEPLOYMENT_TYPE in
        "docker")
            echo "  • Check status: ssh <server> 'docker ps'"
            echo "  • View logs: ssh <server> 'docker logs <container>'"
            echo "  • Scale services: ssh <server> 'docker-compose up -d --scale <service>=N'"
            ;;
        "kubernetes")
            echo "  • Check pods: kubectl get pods -n $NAMESPACE"
            echo "  • View logs: kubectl logs -f <pod> -n $NAMESPACE"
            echo "  • Scale deployment: kubectl scale deployment <name> --replicas=N -n $NAMESPACE"
            ;;
        "hybrid")
            echo "  • Use cloud provider CLI tools"
            echo "  • Check cloud provider dashboards"
            ;;
    esac
    
    echo
    echo -e "${BLUE}Next Steps:${NC}"
    echo "  1. Update your DNS to point $DOMAIN_NAME to the load balancer"
    echo "  2. Visit https://$DOMAIN_NAME to access the application"
    echo "  3. Login with email: $ADMIN_EMAIL"
    echo "  4. Configure your crawler settings in the admin panel"
    echo "  5. Monitor the distributed system using the provided commands"
    echo
    echo -e "${GREEN}Distributed deployment completed successfully!${NC}"
}

# Main deployment function
main() {
    echo -e "${BLUE}StratagemAI Distributed Deployment Script${NC}"
    echo -e "${BLUE}==========================================${NC}"
    echo
    
    # Get deployment configuration
    get_deployment_config
    
    # Create deployment files based on type
    case $DEPLOYMENT_TYPE in
        "docker")
            create_docker_compose_files
            deploy_docker_services
            ;;
        "kubernetes")
            create_kubernetes_manifests
            deploy_kubernetes_services
            ;;
        "hybrid")
            deploy_hybrid_services
            ;;
    esac
    
    # Verify deployment
    verify_deployment
    
    # Display summary
    display_deployment_summary
}

# Run main function
main "$@"
