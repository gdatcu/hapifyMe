import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  Image,
  StyleSheet,
  TouchableOpacity,
  FlatList,
  ActivityIndicator,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../context/AuthContext';
import { colors } from '../theme/colors';
import { api, getFullImageUrl } from '../services/api';
import { Post } from '../types';
import { PostCard } from '../components/PostCard';

export const ProfileScreen = ({ navigation }: any) => {
  const { user, logout } = useAuth();
  const [posts, setPosts] = useState<Post[]>([]);
  const [isLoading, setIsLoading] = useState(true);

  const fetchUserPosts = async () => {
    if (!user) return;
    try {
      const res = await api.get(`/users/${user.username}/posts`);
      if (res.data?.success) {
        setPosts(res.data.data);
      }
    } catch (e) {
      console.warn('Error loading user posts:', e);
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    fetchUserPosts();
  }, [user]);

  const renderHeader = () => (
    <View style={styles.profileHeader}>
      {/* Banner */}
      <View style={styles.banner} />

      {/* Avatar & Main Meta */}
      <View style={styles.avatarRow}>
        <Image
          source={{ uri: getFullImageUrl(user?.profile_pic) }}
          style={styles.avatar}
        />
        <TouchableOpacity style={styles.logoutBtn} onPress={logout}>
          <Ionicons name="log-out-outline" size={18} color="#ef4444" />
          <Text style={styles.logoutText}>Sign Out</Text>
        </TouchableOpacity>
      </View>

      <Text style={styles.fullName}>{user?.first_name} {user?.last_name}</Text>
      <Text style={styles.handle}>@{user?.username}</Text>

      {/* Stats Chips */}
      <View style={styles.statsContainer}>
        <View style={styles.statBox}>
          <Text style={styles.statNumber}>{user?.num_posts ?? 0}</Text>
          <Text style={styles.statLabel}>POSTS</Text>
        </View>
        <View style={styles.statBox}>
          <Text style={styles.statNumber}>{user?.num_likes ?? 0}</Text>
          <Text style={styles.statLabel}>LIKES</Text>
        </View>
        <View style={styles.statBox}>
          <Text style={styles.statNumber}>{user?.friends_count ?? 0}</Text>
          <Text style={styles.statLabel}>FRIENDS</Text>
        </View>
      </View>

      <Text style={styles.wallTitle}>Timeline Posts</Text>
    </View>
  );

  return (
    <View style={styles.container}>
      <FlatList
        data={posts}
        keyExtractor={(item) => item.id.toString()}
        ListHeaderComponent={renderHeader}
        renderItem={({ item }) => (
          <PostCard
            post={item}
            onPress={() => navigation.navigate('PostDetail', { postId: item.id })}
          />
        )}
        ListEmptyComponent={
          !isLoading ? (
            <View style={styles.empty}>
              <Text style={styles.emptyText}>You haven't posted anything yet.</Text>
            </View>
          ) : undefined
        }
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  profileHeader: {
    marginBottom: 16,
  },
  banner: {
    height: 110,
    backgroundColor: colors.cardBackground,
  },
  avatarRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-end',
    paddingHorizontal: 20,
    marginTop: -45,
    marginBottom: 12,
  },
  avatar: {
    width: 90,
    height: 90,
    borderRadius: 45,
    borderWidth: 3,
    borderColor: colors.background,
  },
  logoutBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: 'rgba(239, 68, 68, 0.1)',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: 'rgba(239, 68, 68, 0.3)',
  },
  logoutText: {
    color: '#ef4444',
    fontSize: 13,
    fontWeight: '700',
  },
  fullName: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '800',
    paddingHorizontal: 20,
  },
  handle: {
    color: colors.textMuted,
    fontSize: 14,
    paddingHorizontal: 20,
    marginTop: 2,
  },
  statsContainer: {
    flexDirection: 'row',
    gap: 12,
    paddingHorizontal: 20,
    marginTop: 18,
  },
  statBox: {
    flex: 1,
    backgroundColor: colors.cardBackground,
    borderRadius: 12,
    paddingVertical: 12,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  statNumber: {
    color: colors.primary,
    fontSize: 18,
    fontWeight: '800',
  },
  statLabel: {
    color: colors.textLight,
    fontSize: 11,
    fontWeight: '700',
    marginTop: 2,
    letterSpacing: 0.5,
  },
  wallTitle: {
    color: colors.text,
    fontSize: 18,
    fontWeight: '800',
    paddingHorizontal: 20,
    marginTop: 24,
    marginBottom: 8,
  },
  empty: {
    padding: 32,
    alignItems: 'center',
  },
  emptyText: {
    color: colors.textMuted,
    fontSize: 15,
  },
});
